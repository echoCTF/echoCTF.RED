<?php

namespace app\modules\sales\commands;

use yii\base\Action;
use yii\console\ExitCode;
use app\modules\sales\models\Price;

/**
 * Create a Stripe customer portal configuration for a single product.
 *
 * Subscribers of the product can switch between its active recurring prices
 * (a shorter interval applies at the end of the paid period) and can cancel
 * at the end of the period. The prices are taken from the local database, so
 * import the product first. Every run creates a new configuration.
 *
 * Put the printed ID in the `portal_configuration` metadata of the product.
 *
 * Usage:
 *   ./backend/yii sales/create-portal prod_community
 */
class CreatePortalAction extends Action
{
  public function run($product_id)
  {
    $prices = Price::find()->select('id')->where(['product_id' => $product_id, 'active' => 1, 'ptype' => 'recurring'])->column();
    if (!$prices) {
      echo "No active recurring prices for product $product_id\n";
      return ExitCode::DATAERR;
    }

    \Stripe\Stripe::setEnableTelemetry(false);
    $stripe = new \Stripe\StripeClient(\Yii::$app->sys->stripe_apiKey);
    $configuration = $stripe->billingPortal->configurations->create([
      'features' => [
        'subscription_update' => [
          'enabled' => true,
          'default_allowed_updates' => ['price'],
          'proration_behavior' => 'always_invoice',
          'products' => [['product' => $product_id, 'prices' => $prices]],
          'schedule_at_period_end' => ['conditions' => [['type' => 'shortening_interval']]],
        ],
        'subscription_cancel' => [
          'enabled' => true,
          'mode' => 'at_period_end',
          'cancellation_reason' => [
            'enabled' => true,
            'options' => ['too_expensive', 'missing_features', 'switched_service', 'unused', 'other'],
          ],
        ],
        'invoice_history' => ['enabled' => true],
        'payment_method_update' => ['enabled' => true],
        'customer_update' => ['enabled' => true, 'allowed_updates' => ['email', 'address', 'tax_id']],
      ],
    ]);

    printf("Created portal configuration: %s\n", $configuration->id);
    return ExitCode::OK;
  }
}
