<?php

namespace app\modules\sales\commands;

use yii\base\Action;
use yii\console\ExitCode;

/**
 * Export the active products and their active prices from Stripe as a JSON
 * catalog, in the format read by sales/push-products
 * (see docs/stripe-catalog.example.json).
 *
 * Prices without a lookup_key get a suggested one. Tiered, metered and
 * pay-what-you-want prices are skipped, push-products can't handle them.
 * Notes and skipped prices go to stderr, the catalog goes to stdout or the file.
 *
 * Usage:
 *   ./backend/yii sales/export-products > catalog.json
 *   ./backend/yii sales/export-products catalog.json
 */
class ExportProductsAction extends Action
{
  public function run($file = null)
  {
    \Stripe\Stripe::setEnableTelemetry(false);
    $stripe = new \Stripe\StripeClient(\Yii::$app->sys->stripe_apiKey);

    $pricesByProduct = [];
    foreach ($stripe->prices->all(['active' => true, 'limit' => 100])->autoPagingIterator() as $price) {
      $pricesByProduct[$price->product][] = $price;
    }

    $catalog = ['products' => []];
    foreach ($stripe->products->all(['active' => true, 'limit' => 100])->autoPagingIterator() as $product) {
      $out = ['id' => $product->id, 'name' => $product->name];
      if (!empty($product->description)) {
        $out['description'] = $product->description;
      }
      $metadata = self::unstringify($product->metadata->toArray());
      if ($metadata !== []) {
        $out['metadata'] = $metadata;
      }

      $out['prices'] = [];
      foreach ($pricesByProduct[$product->id] ?? [] as $price) {
        if ($price->unit_amount === null) {
          $this->controller->stderr(sprintf("SKIP: %s on %s is tiered, metered or pay-what-you-want\n", $price->id, $product->id));
          continue;
        }
        $p = ['lookup_key' => !empty($price->lookup_key) ? $price->lookup_key : self::suggestKey($product, $price)];
        if (!empty($price->nickname)) {
          $p['nickname'] = $price->nickname;
        }
        $p['unit_amount'] = intval($price->unit_amount);
        $p['currency'] = $price->currency;
        if (!empty($price->recurring)) {
          $p['recurring'] = [
            'interval' => $price->recurring->interval,
            'interval_count' => intval($price->recurring->interval_count),
          ];
        }
        $priceMeta = self::unstringify($price->metadata->toArray());
        if ($priceMeta !== []) {
          $p['metadata'] = $priceMeta;
        }
        $out['prices'][] = $p;
      }

      if ($out['prices'] === []) {
        $this->controller->stderr(sprintf("NOTE: %s (%s) has no usable active prices\n", $product->id, $product->name));
      }
      $catalog['products'][] = $out;
    }

    $json = json_encode($catalog, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    if ($file === null) {
      echo $json;
    } elseif (file_put_contents($file, $json) === false) {
      $this->controller->stderr("Failed to write $file\n");
      return ExitCode::IOERR;
    }
    return ExitCode::OK;
  }

  /**
   * Stripe stores metadata as strings. Turn integers back into numbers and
   * network_ids back into a list so the file matches the example catalog.
   */
  private static function unstringify(array $metadata): array
  {
    $out = [];
    foreach ($metadata as $k => $v) {
      if ($k === 'network_ids') {
        $out[$k] = array_values(array_map('intval', array_filter(array_map('trim', explode(',', $v)), 'strlen')));
      } elseif (preg_match('/^-?(0|[1-9][0-9]*)$/', $v)) {
        $out[$k] = intval($v);
      } else {
        $out[$k] = $v;
      }
    }
    return $out;
  }

  /**
   * Suggest a lookup_key such as vip_month_eur_1000 for prices that have none.
   */
  private static function suggestKey($product, $price): string
  {
    $base = $product->metadata['shortcode'] ?? $product->name;
    $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '_', $base), '_'));
    $period = 'once';
    if (!empty($price->recurring)) {
      $count = intval($price->recurring->interval_count);
      $period = ($count > 1 ? $count : '') . $price->recurring->interval;
    }
    return sprintf('%s_%s_%s_%d', $base, $period, $price->currency, $price->unit_amount);
  }
}
