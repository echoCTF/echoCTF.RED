<?php

namespace app\modules\subscription\components;

use Yii;
use yii\db\Expression;

/**
 * Marks the promo code (table promo_code, see the Promo Campaigns of the
 * backend) of a paid checkout session or of a new subscription as redeemed and
 * stores the player that paid with it.
 *
 * The Stripe webhook calls queue() for each event. The code is single use, so
 * the first event that carries it sets `redeemed_at`, later events (the session
 * and the subscription of one purchase, or a retry) leave it as it is.
 */
class PromoCodeRecorder
{
  /** @var array[] the codes of an object by `type:id`, one lookup at Stripe for each */
  protected static $cache = [];

  /**
   * Record the event after the response of the webhook was sent
   *
   * @param \Stripe\Event|array $event the verified event
   */
  public static function queue($event)
  {
    if (!Yii::$app instanceof \yii\web\Application) {
      static::record($event);
      return;
    }
    Yii::$app->response->on(\yii\web\Response::EVENT_AFTER_SEND, function () use ($event) {
      ignore_user_abort(true);
      if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
      }
      static::record($event);
    });
  }

  /**
   * @param \Stripe\Event|array $event the verified event
   */
  public static function record($event)
  {
    try {
      $event = json_decode(json_encode($event));
      $o = $event->data->object;
      switch ($event->type) {
        case 'checkout.session.completed':
          if (($o->payment_status ?? null) !== 'paid') {
            return;
          }
          $type = 'checkout.session';
          break;
        case 'customer.subscription.created':
          if (($o->status ?? null) !== 'active') {
            return;
          }
          $type = 'subscription';
          break;
        default:
          return;
      }
      $codes = static::codes($o->discounts ?? [], $type, $o->id);
      if (!$codes) {
        return;
      }
      $buyer = static::buyer($o);
      foreach ($codes as $code) {
        Yii::$app->db->createCommand()->update(
          'promo_code',
          ['redeemed_at' => new Expression('NOW()'), 'redeemed_event' => $o->id, 'redeemed_player_id' => $buyer],
          ['and', ['code' => $code], ['redeemed_at' => null]]
        )->execute();
      }
    } catch (\Throwable $e) {
      Yii::error('Promo code record failed: ' . $e->getMessage());
    }
  }

  /**
   * The player that paid: the player of the Stripe customer, or for a checkout
   * session the `player_id` it was created with.
   *
   * @param \stdClass $o the subscription or the checkout session of the event
   * @return int|null the id of the player
   */
  public static function buyer($o)
  {
    if (is_string($o->customer ?? null) && $o->customer !== '') {
      $id = (new \yii\db\Query())->select('id')->from('player')->where(['stripe_customer_id' => $o->customer])->scalar();
      if ($id) {
        return (int) $id;
      }
    }
    $id = (int) ($o->metadata->player_id ?? 0);
    return $id > 0 && (new \yii\db\Query())->from('player')->where(['id' => $id])->exists() ? $id : null;
  }

  /**
   * The players that a code was generated for, when it is not the buyer
   *
   * @param string[] $codes the codes of a purchase
   * @param string|null $buyer the username of the player that paid
   * @return string|null usernames separated by a comma, null when every code is the buyer's or is not a campaign code
   */
  public static function issuedToOthers($codes, $buyer)
  {
    if (!$codes) {
      return null;
    }
    $names = (new \yii\db\Query())->select('p.username')->distinct()
      ->from(['c' => 'promo_code'])->innerJoin(['p' => 'player'], 'p.id = c.player_id')
      ->where(['c.code' => $codes])->column();
    $names = array_values(array_diff($names, [(string) $buyer]));
    return $names ? implode(', ', $names) : null;
  }

  /**
   * The customer-facing promotion codes of the discounts of a subscription or
   * of a checkout session. A subscription keeps the ids of its discounts, so
   * they are expanded with one extra call to Stripe.
   *
   * @param array $discounts the `discounts` of the object of the event
   * @param string $type `subscription` or `checkout.session`
   * @param string $id the id of that subscription or session
   * @return string[] the codes, empty when no code was used
   */
  public static function codes($discounts, $type, $id)
  {
    $key = $type . ':' . $id;
    if (isset(static::$cache[$key])) {
      return static::$cache[$key];
    }
    $codes = [];
    try {
      $discounts = (array) $discounts;
      // a code used at checkout is applied to the first invoice of the subscription,
      // the discounts of the subscription itself can be empty, so a subscription is
      // always read back from Stripe together with its latest invoice
      if ($type === 'subscription') {
        $object = \Stripe\Subscription::retrieve(['id' => $id, 'expand' => ['discounts', 'latest_invoice.discounts']]);
        $discounts = json_decode(json_encode($object->discounts)) ?: [];
        $invoice = json_decode(json_encode($object->latest_invoice));
        if (is_object($invoice) && !empty($invoice->discounts)) {
          $discounts = array_merge($discounts, array_filter((array) $invoice->discounts, 'is_object'));
        }
      } elseif ($discounts && !is_object(reset($discounts))) {
        $object = \Stripe\Checkout\Session::retrieve(['id' => $id, 'expand' => ['discounts']]);
        $discounts = json_decode(json_encode($object->discounts)) ?: [];
      }
      foreach ($discounts as $discount) {
        $promo = $discount->promotion_code ?? null;
        if (is_object($promo)) {
          $promo = $promo->id;
        }
        if (is_string($promo) && $promo !== '') {
          $codes[] = \Stripe\PromotionCode::retrieve($promo)->code;
        }
      }
      if (!$codes && $discounts) {
        Yii::warning('Discounts of ' . $id . ' without a promotion code: ' . json_encode($discounts));
      }
    } catch (\Throwable $e) {
      Yii::error('Could not read the promotion code of ' . $id . ': ' . $e->getMessage());
      return [];
    }
    return static::$cache[$key] = array_values(array_unique($codes));
  }
}
