<?php

namespace app\modules\subscription\components;

use Yii;
use yii\db\Query;

/**
 * Posts the interesting Stripe events that the subscription webhook receives to
 * the Discord webhook of the `sales_discord_webhook` sysconfig key (Settings,
 * Configure). Nothing is posted when that key is empty.
 *
 * Events: a new subscription (customer.subscription.created, active), a one-off
 * purchase (checkout.session.completed, paid), a refund (charge.refunded), a
 * dispute opened and closed (charge.dispute.created, charge.dispute.closed),
 * a canceled subscription (customer.subscription.deleted) and a failed payment
 * (invoice.payment_failed). The events have to be enabled on the Stripe webhook
 * endpoint, see docs/Stripe.md.
 *
 * Every event is posted once, Stripe sends the same event again when it retries.
 * The message has the platform username of the player, never the email.
 * The sales of a new subscription and of a one-off purchase show the Stripe
 * promotion code the player used, so a code made for one email or News item
 * tells which message led to the sale.
 *
 * An event that the webhook could not apply is posted too, with a last line
 * `Webhook error: ...` that has the reason.
 * Posting never throws and never changes the answer of the webhook.
 *
 * On a web request the post runs after the response was sent, `queue()` ends the
 * request with fastcgi_finish_request() (PHP-FPM) so Stripe does not wait for
 * Discord. On the console (webhook/replay) and without PHP-FPM it posts at once.
 */
class StripeDiscordNotifier
{
  /** @var int seconds the id of a posted event is remembered, Stripe retries for three days */
  const REMEMBER = 259200;

  /**
   * Post the event after the response of the webhook was sent
   *
   * @param \Stripe\Event|array $event the verified event
   * @param string|null $error the reason the webhook could not apply the event
   */
  public static function queue($event, $error = null)
  {
    if (!Yii::$app instanceof \yii\web\Application) {
      static::notify($event, $error);
      return;
    }
    Yii::$app->response->on(\yii\web\Response::EVENT_AFTER_SEND, function () use ($event, $error) {
      ignore_user_abort(true);
      if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
      }
      static::notify($event, $error);
    });
  }

  /**
   * @param \Stripe\Event|array $event the verified event
   * @param string|null $error the reason the webhook could not apply the event
   */
  public static function notify($event, $error = null)
  {
    try {
      $webhook = trim((string) Yii::$app->sys->sales_discord_webhook);
      if ($webhook === '') {
        return;
      }
      $event = json_decode(json_encode($event));
      $text = static::describe($event->type, $event->data->object);
      if ($text === null) {
        return;
      }
      if ($error !== null && $error !== '') {
        $text .= "\nWebhook error: " . $error;
      }
      // post each event once
      $mc = Yii::$app->cache->memcache;
      $key = 'stripe_discord:' . $event->id;
      if (!$mc->add($key, 1, static::REMEMBER)) {
        return;
      }
      if (!static::post($webhook, $text)) {
        // let a retry or a replay of the event try again
        $mc->delete($key);
      }
    } catch (\Throwable $e) {
      Yii::error('Stripe Discord notice failed: ' . $e->getMessage());
    }
  }

  /**
   * @param string $type the Stripe event type
   * @param \stdClass $o the object of the event
   * @return string|null the message, null for an event that is not announced
   */
  protected static function describe($type, $o)
  {
    switch ($type) {
      case 'customer.subscription.created':
        if (($o->status ?? null) !== 'active') {
          return null;
        }
        $item = $o->items->data[0] ?? null;
        $player = static::playerByCustomer($o->customer ?? null);
        $codes = PromoCodeRecorder::codes($o->discounts ?? [], 'subscription', $o->id);
        return static::line('New subscription', [
          'Plan' => $item ? static::productName($item->price->product ?? null) : null,
          'Amount' => $item ? static::money($item->price->unit_amount ?? null, $item->price->currency ?? null) . static::interval($item->price->recurring ?? null) : null,
          'Promo code' => $codes ? implode(', ', $codes) : null,
          'Code issued to' => PromoCodeRecorder::issuedToOthers($codes, $player),
          'Player' => $player,
          'Subscription' => $o->id,
        ]);
      case 'checkout.session.completed':
        if (($o->mode ?? null) !== 'payment' || ($o->payment_status ?? null) !== 'paid') {
          return null;
        }
        $player = static::playerById($o->metadata->player_id ?? null);
        $codes = PromoCodeRecorder::codes($o->discounts ?? [], 'checkout.session', $o->id);
        return static::line('New purchase', [
          'Product' => static::productByPrice($o->metadata->price_id ?? null),
          'Amount' => static::money($o->amount_total ?? null, $o->currency ?? null),
          'Promo code' => $codes ? implode(', ', $codes) : null,
          'Code issued to' => PromoCodeRecorder::issuedToOthers($codes, $player),
          'Player' => $player,
          'Session' => $o->id,
        ]);
      case 'charge.refunded':
        return static::line(!empty($o->refunded) ? 'Refund' : 'Partial refund', [
          'Refunded' => static::money($o->amount_refunded ?? null, $o->currency ?? null) . ' of ' . static::money($o->amount ?? null, $o->currency ?? null),
          'Player' => static::playerByCustomer($o->customer ?? null),
          'Charge' => $o->id,
        ]);
      case 'charge.dispute.created':
        return static::line('Dispute opened', [
          'Amount' => static::money($o->amount ?? null, $o->currency ?? null),
          'Reason' => $o->reason ?? null,
          'Respond by' => !empty($o->evidence_details->due_by) ? gmdate('Y-m-d H:i', $o->evidence_details->due_by) . ' UTC' : null,
          'Player' => static::playerByCharge($o->charge ?? null),
          'Dispute' => 'https://dashboard.stripe.com/disputes/' . $o->id,
        ]);
      case 'charge.dispute.closed':
        return static::line('Dispute closed (' . ($o->status ?? 'unknown') . ')', [
          'Amount' => static::money($o->amount ?? null, $o->currency ?? null),
          'Reason' => $o->reason ?? null,
          'Player' => static::playerByCharge($o->charge ?? null),
          'Dispute' => 'https://dashboard.stripe.com/disputes/' . $o->id,
        ]);
      case 'customer.subscription.deleted':
        $item = $o->items->data[0] ?? null;
        return static::line('Subscription canceled', [
          'Plan' => $item ? static::productName($item->price->product ?? null) : null,
          'Reason' => $o->cancellation_details->reason ?? null,
          'Player' => static::playerByCustomer($o->customer ?? null) ?: static::playerBySubscription($o->id ?? null),
          'Subscription' => $o->id,
        ]);
      case 'invoice.payment_failed':
        return static::line('Payment failed', [
          'Amount' => static::money($o->amount_due ?? null, $o->currency ?? null),
          'Attempt' => $o->attempt_count ?? null,
          'Player' => static::playerByCustomer($o->customer ?? null),
          'Invoice' => $o->id,
        ]);
    }
    return null;
  }

  /**
   * @param string $title
   * @param array $fields label => value, the empty values are left out
   * @return string
   */
  protected static function line($title, array $fields)
  {
    $out = '**' . $title . '**';
    foreach ($fields as $label => $value) {
      if ($value !== null && $value !== '') {
        $out .= "\n" . $label . ': ' . $value;
      }
    }
    return $out;
  }

  /**
   * @param int|null $minor amount in the smallest unit of the currency
   * @param string|null $currency
   * @return string|null
   */
  protected static function money($minor, $currency)
  {
    if ($minor === null) {
      return null;
    }
    return number_format($minor / 100, 2, '.', '') . ' ' . strtoupper((string) $currency);
  }

  /**
   * @param \stdClass|null $recurring the recurring part of a Stripe price
   * @return string for example " / month", empty for a one-off price
   */
  protected static function interval($recurring)
  {
    if ($recurring === null || empty($recurring->interval)) {
      return '';
    }
    $count = (int) ($recurring->interval_count ?? 1);
    return ' / ' . ($count > 1 ? $count . ' ' . $recurring->interval . 's' : $recurring->interval);
  }

  protected static function productName($productId)
  {
    if (!is_string($productId) || $productId === '') {
      return null;
    }
    $name = (new Query())->select('name')->from('product')->where(['id' => $productId])->scalar();
    return $name ?: $productId;
  }

  protected static function productByPrice($priceId)
  {
    if (!is_string($priceId) || $priceId === '') {
      return null;
    }
    $row = (new Query())->select(['p.name', 'p.id'])->from(['pr' => 'price'])->innerJoin(['p' => 'product'], 'p.id=pr.product_id')->where(['pr.id' => $priceId])->one();
    return $row ? $row['name'] : $priceId;
  }

  protected static function playerById($playerId)
  {
    $playerId = (int) $playerId;
    return $playerId > 0 ? (new Query())->select('username')->from('player')->where(['id' => $playerId])->scalar() ?: null : null;
  }

  protected static function playerByCustomer($customerId)
  {
    if (!is_string($customerId) || $customerId === '') {
      return null;
    }
    return (new Query())->select('username')->from('player')->where(['stripe_customer_id' => $customerId])->scalar() ?: null;
  }

  /**
   * The player of a subscription, for when the customer id is not on the player any more
   * (for example after the Stripe customer was deleted).
   *
   * @param string|null $subscriptionId
   * @return string|null the username
   */
  protected static function playerBySubscription($subscriptionId)
  {
    if (!is_string($subscriptionId) || $subscriptionId === '') {
      return null;
    }
    return (new Query())->select('p.username')->from('player_subscription ps')
      ->innerJoin('player p', 'p.id = ps.player_id')
      ->where(['ps.subscription_id' => $subscriptionId])->scalar() ?: null;
  }

  protected static function playerByCharge($chargeId)
  {
    if (!is_string($chargeId) || $chargeId === '') {
      return null;
    }
    try {
      return static::playerByCustomer(\Stripe\Charge::retrieve($chargeId)->customer);
    } catch (\Throwable $e) {
      Yii::error('Stripe Discord notice could not read charge ' . $chargeId . ': ' . $e->getMessage());
      return null;
    }
  }

  /**
   * @param string $webhook Discord webhook url
   * @param string $text
   * @return bool true when Discord answered with a 2xx status
   */
  protected static function post($webhook, $text)
  {
    $ch = curl_init($webhook);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['content' => mb_substr($text, 0, 2000)]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status < 200 || $status >= 300) {
      Yii::error('Stripe Discord notice got HTTP ' . $status);
      return false;
    }
    return true;
  }
}
