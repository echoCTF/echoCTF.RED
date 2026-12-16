<?php

namespace app\modules\subscription\actions;

use Yii;
use yii\data\ActiveDataProvider;
use yii\web\NotFoundHttpException;
use yii\db\Expression;

use app\models\Player;
use app\models\Notification;
use app\modules\subscription\models\PlayerSubscription;
use app\modules\subscription\models\Subscription;
use app\modules\subscription\models\Customer;
use app\modules\subscription\models\Price;
use app\modules\subscription\models\PlayerProduct;
use yii\base\UserException;

/**
 * REST action to handle the Webhook events from Stripe
 */
class WebhookRestAction extends \yii\rest\Action
{
  public $modelClass = "\app\modules\subscription\models\PlayerSubscription";
  public $serializer = 'yii\rest\Serializer';
  /** @var int the status of the last processed event */
  public $statusCode = 200;
  private $webhookId = null;

  /**
   * Keep the cancellation reason, feedback and comment Stripe sends with a
   * canceled subscription, one row per subscription
   */
  protected function recordCancellation($object)
  {
    try {
      $details = $object->cancellation_details ?? null;
      if ($details === null || ($details->reason ?? null) === null) {
        return;
      }
      $player = Player::findOne(['stripe_customer_id' => $object->customer]);
      if ($player === null) {
        return;
      }
      \Yii::$app->db->createCommand()->upsert('subscription_cancellation', [
        'player_id' => $player->id,
        'subscription_id' => $object->id,
        'reason' => $details->reason,
        'feedback' => $details->feedback ?? null,
        'comment' => $details->comment ?? null,
        'created_at' => new Expression('NOW()'),
        'updated_at' => new Expression('NOW()'),
      ], [
        'reason' => $details->reason,
        'feedback' => $details->feedback ?? null,
        'comment' => $details->comment ?? null,
        'updated_at' => new Expression('NOW()'),
      ])->execute();
    } catch (\Throwable $e) {
      Yii::error($e);
    }
  }

  public function run()
  {

    \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

    \Stripe\Stripe::setApiKey(\Yii::$app->sys->stripe_apiKey);
    \Stripe\Stripe::setEnableTelemetry(false);

    $webhookSecret = \Yii::$app->sys->stripe_webhookSecret;
    if ($webhookSecret === false) {
      return ['status' => 'error', 'message' => 'No Webhook secret configured!'];
    }

    try {
      // Parse the message body and check the signature
      $event = \Stripe\Webhook::constructEvent(
        Yii::$app->request->getRawBody(),
        Yii::$app->request->headers->get('stripe-signature'),
        $webhookSecret
      );
    } catch (\Throwable $e) {
      $this->setStatus(403);
      Yii::error($e);
      return ['error' => $e->getMessage()];
    }
    return $this->processEvent($event);
  }

  /**
   * Apply a verified Stripe event and keep the error of a failed one on its
   * stripe_webhook row
   * @param \Stripe\Event $event
   * @param int|null $webhookId the stripe_webhook row of a failed event that is replayed
   * @return array the response body, with an 'error' key on failure
   */
  public function processEvent($event, $webhookId = null)
  {
    $this->statusCode = 200;
    $this->webhookId = null;
    $result = $this->handleEvent($event, $webhookId);
    if (isset($result['error']) && $this->webhookId !== null) {
      \Yii::$app->db->createCommand()->update('stripe_webhook', ['error' => (string)$result['error']], ['id' => $this->webhookId])->execute();
    }
    // sales, refunds and disputes go to the sales Discord webhook, when it is set, also when the event failed
    \app\modules\subscription\components\StripeDiscordNotifier::queue($event, isset($result['error']) ? (string) $result['error'] : null);
    // a promo code that was used is marked as redeemed on its campaign
    \app\modules\subscription\components\PromoCodeRecorder::queue($event);
    return $result;
  }

  protected function setStatus(int $code)
  {
    $this->statusCode = $code;
    if (\Yii::$app->response instanceof \yii\web\Response) {
      \Yii::$app->response->statusCode = $code;
    }
  }

  protected function handleEvent($event, $webhookId = null)
  {
    $type = $event['type'];
    $object = $event['data']['object'];
    if ($webhookId === null) {
      \Yii::$app->db->createCommand()->insert('stripe_webhook', [
        'type' => $type,
        'object' => $object,
        'object_id' => $object->id,
        'event_id' => $event['id'],
      ])->execute();
      $webhookId = \Yii::$app->db->getLastInsertID();
    } else {
      \Yii::$app->db->createCommand()->update('stripe_webhook', ['error' => null], ['id' => $webhookId])->execute();
    }
    $this->webhookId = $webhookId;

    switch ($type) {
      // Checkout can create the subscription already active, without a later updated event
      case 'customer.subscription.created':
        if ($object->status !== 'active') {
          break;
        }
        // message received when subscription created, renewed or canceled
      case 'customer.subscription.updated':
        $this->recordCancellation($object);
        $player = Player::findOne(['stripe_customer_id' => $object->customer]);
        if ($player === null) {
          $this->setStatus(400);
          return ['error' => 'No such customer exists on the platform.'];
        }
        $ps = PlayerSubscription::find()->where(['player_id' => $player->id])->one();
        // Keep access while Stripe retries a failed renewal
        $isActive = in_array($object->status, ['active', 'past_due'], true);
        $transaction = \Yii::$app->db->beginTransaction();
        try {
          if ($ps === null) {
            $ps = new PlayerSubscription;
            $ps->player_id = $player->id;
            $ps->created_at = new \yii\db\Expression("NOW()");
          } else {
            // cancel subscription extras in case new metadata have other networks, keep the API token
            $ps->cancel(true);
            // If currently there is an active subscription then just
            if ($ps->active == 1 && !$isActive) {
              $ps->updated_at = new \yii\db\Expression("NOW()");
              $ps->active = 0;
              $ps->revokeApiToken();
              $ps->removeBadges();
              $ps->save();
              $transaction->commit();
              return ['status' => 'success', 'message' => 'canceled subscription'];
            }
          }

          $ps->subscription_id = $object->id;
          $si = $object->items->data[0];
          $starting = $si->current_period_start ?? $object->current_period_start ?? null;
          $ending = $si->current_period_end ?? $object->current_period_end ?? null;
          if ($starting === null || $ending === null) {
            throw new \yii\base\UserException('Subscription period not found in the Stripe event.');
          }
          $ps->starting = new \yii\db\Expression('from_unixtime(:starting)', [':starting' => intval($starting)]);
          $ps->ending = new \yii\db\Expression('from_unixtime(:ending)', [':ending' => intval($ending)]);
          $ps->active = $isActive ? 1 : 0;
          $ps->price_id = $si->plan->id ?? $si->price->id ?? null;
          $ps->updated_at = new \yii\db\Expression("NOW()");
          $ps->save();
          // Only give perks to active subscriptions
          if (intval($ps->active) === 1)
            $ps->give();
          $transaction->commit();
        } catch (\Throwable $e) {
          $transaction->rollBack();
          $this->setStatus(403);
          Yii::error($e);
          return ['error' => $e->getMessage()];
        }
        break;
      /**
       * When a customer is deleted also remove the corresponding id from player
       * (stripe_customer_id)
       */
      case 'customer.deleted':
        $player = Player::findOne(intval($object->metadata->player_id));
        if ($player) {
          Yii::debug($player->updateAttributes(['stripe_customer_id' => null]));
        }
        break;

      /**
       * When a customer is created update the local stripe_customer_id also
       */
      case 'customer.created':
        $transaction = \Yii::$app->db->beginTransaction();
        try {
          Customer::createFromStripe($object);
          $transaction->commit();
        } catch (\Stripe\Exception\InvalidRequestException $e) {
          $transaction->rollBack();
          $this->setStatus(403);
          return ['error' => $e->getMessage()];
        } catch (\Throwable $e) {
          $transaction->rollBack();
          $this->setStatus(403);
          Yii::error($e);
          return ['error' => $e->getMessage()];
        }
        break;
      /**
       * When a subscription is deleted completely then cancel it on our systems
       */
      case 'customer.subscription.deleted':
        $this->recordCancellation($object);
        $transaction = \Yii::$app->db->beginTransaction();
        try {
          Subscription::cancel($object);
          $transaction->commit();
        } catch (\yii\base\UserException $e) {
          $transaction->rollBack();
          $this->setStatus(403);
          Yii::error($e);
          return ['error' => $e->getMessage()];
        }

        break;

      /**
       * Handle product purchases
       */
      case 'checkout.session.completed':
        // Stripe can send the same event more than once, apply each purchase once
        $processed = (new \yii\db\Query())->from('stripe_webhook')
          ->where(['type' => $type, 'object_id' => $object->id])
          ->andWhere(['IS NOT', 'processed_at', null])
          ->exists();
        if ($processed) {
          return ['status' => 'success', 'message' => 'already processed'];
        }
        try {
          if ($object->metadata === [] || !isset($object->metadata->price_id) || !isset($object->metadata->player_id)) {
            throw new UserException('Metadata price_id, player_id and price_id not provided!!!');
          }
          $price = Price::findOne($object->metadata->price_id);
          if ($price === null) {
            throw new UserException('Unknown price ' . $object->metadata->price_id);
          }
          $product = $price->product;
          $player = Player::findOne($object->metadata->player_id);
          if ($object->mode == 'payment' && $object->payment_status == 'paid' && $player !== null && $price->ptype === 'one_time') {
            if (isset($price->metadataObj->days) && intval($price->metadataObj->days) > 0) {
              $pp = new PlayerProduct();
              $pp->player_id = $player->id;
              $pp->product_id = $product->id;
              $pp->price_id = $price->id;
              $pp->metadata = json_encode($object->metadata);
              $pp->ending = new Expression('NOW()+interval :x day', ['x' => intval($price->metadataObj->days)]);
              $pp->save();
            }

            if (isset($price->metadataObj->spins)) {
              $psp = $player->profile->spins;
              if (intval($price->metadataObj->spins) == 0) {
                $psp->setOldAttribute('counter', null);
                $psp->updateAttributes(['counter' => 0]);
              } else {
                $psp->setOldAttribute('counter', null);
                $psp->updateAttributes(['counter' => 0, 'perday' => new Expression('perday+:extras', ['extras' => intval($price->metadataObj->spins)])]);
              }
            }

            // Every paid one-off purchase is announced, not only spin packs
            $player->notify(
              isset($price->metadataObj->notification_type) ? $price->metadataObj->notification_type : 'swal:success', // type
              isset($price->metadataObj->notification_title) ? $price->metadataObj->notification_title : $product->name . ' activated', //title
              isset($price->metadataObj->notification_body) ? $price->metadataObj->notification_body : 'Your ' . $product->name . ' have been activated. Thank you for your support!!!', // body
            );
          }
          \Yii::$app->db->createCommand()->update('stripe_webhook', ['processed_at' => new Expression('NOW()')], ['id' => $webhookId])->execute();
        } catch (\Throwable $e) {
          $this->setStatus(403);
          \Yii::error($e);
          return ['error' => $e->getMessage()];
        }
        break;

      case 'payment_intent.succeeded':
        // charges is not sent on newer API versions, use the PaymentIntent status
        if ($object->status === 'succeeded') {
          try {
            $player = Player::findOne(['stripe_customer_id' => $object->customer]);
            $fingerprint = null;
            try {
              if (!empty($object->latest_charge)) {
                $charge = \Stripe\Charge::retrieve(is_string($object->latest_charge) ? $object->latest_charge : $object->latest_charge->id);
                $fingerprint = $charge->payment_method_details->card->fingerprint ?? null;
              }
            } catch (\Throwable $e) {
              Yii::error($e);
            }
            if ($player !== null)
              Yii::$app->db->createCommand()->insert('player_payment_history', [
                'payment_id' => $object->id,
                'player_id' => $player->id,
                'card_fingerprint' => $fingerprint,
                'amount' => $object->amount,
                'metadata' => \yii\helpers\Json::encode($object, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'created_at' => new Expression('NOW()'),
              ])->execute();
          } catch (\Throwable $e) {
            Yii::error($e);
          }
        }

        break;
      case 'charge.refunded':
        try {
          $player = Player::findOne(['stripe_customer_id' => $object->customer]);
          if ($player !== null)
            Yii::$app->db->createCommand()->insert('player_payment_history', [
              'payment_id' => $object->id,
              'player_id' => $player->id,
              'card_fingerprint' => $object->payment_method_details->card->fingerprint ?? null,
              'amount' => -$object->amount,
              'metadata' => \yii\helpers\Json::encode($object, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
              'created_at' => new Expression('NOW()'),
            ])->execute();
        } catch (\Throwable $e) {
          Yii::error($e);
        }

        // Take back a fully refunded one-time purchase, once per charge
        $revoked = (new \yii\db\Query())->from('stripe_webhook')
          ->where(['type' => $type, 'object_id' => $object->id])
          ->andWhere(['IS NOT', 'processed_at', null])
          ->exists();
        if ($object->refunded === true && !$revoked && !empty($object->payment_intent)) {
          try {
            $session = \Stripe\Checkout\Session::all(['payment_intent' => $object->payment_intent, 'limit' => 1])->data[0] ?? null;
            $price = ($session !== null && $session->mode === 'payment' && isset($session->metadata->price_id)) ? Price::findOne($session->metadata->price_id) : null;
            $player = $price !== null ? Player::findOne(intval($session->metadata->player_id)) : null;
            if ($price !== null && $player !== null && $price->ptype === 'one_time') {
              $pp = PlayerProduct::find()
                ->where(['player_id' => $player->id, 'price_id' => $price->id])
                ->andWhere(['>', 'ending', new Expression('NOW() - INTERVAL 1 DAY')])
                ->orderBy(['id' => SORT_DESC])
                ->one();
              if ($pp !== null) {
                // Past the one day grace, so the frontend and the expiry cron both treat it as ended
                $pp->updateAttributes(['ending' => new Expression('NOW() - INTERVAL 1 DAY')]);
              }
              // Timed packs lose their spins when the expiry cron removes them
              if (isset($price->metadataObj->spins) && intval($price->metadataObj->spins) > 0 && intval($price->metadataObj->days ?? 0) <= 0) {
                $player->profile->spins->updateAttributes(['perday' => new Expression('GREATEST(:base, perday - :spins)', [':base' => intval(\Yii::$app->sys->spins_per_day), ':spins' => intval($price->metadataObj->spins)])]);
              }
            }
            \Yii::$app->db->createCommand()->update('stripe_webhook', ['processed_at' => new Expression('NOW()')], ['id' => $webhookId])->execute();
          } catch (\Throwable $e) {
            $this->setStatus(403);
            \Yii::error($e);
            return ['error' => $e->getMessage()];
          }
        }
        break;
      default:
        // Unhandled event type
    }

    return ['status' => 'success'];
  }
}
