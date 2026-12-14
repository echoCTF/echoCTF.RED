<?php

namespace app\modules\sales\commands;

use yii\base\Action;
use yii\console\ExitCode;
use yii\db\Expression;
use app\modules\frontend\models\Player;

/**
 * Pull the cancellation reason, feedback and comment of the subscriptions
 * Stripe already has (canceled ones and the ones set to cancel at the end of
 * the period) into subscription_cancellation.
 *
 * A subscription has one row, so running it again only refreshes the rows.
 * The row is dated when the cancellation was requested (Stripe canceled_at).
 *
 * Usage:
 *   ./backend/yii sales/pull-cancellations        store the reasons
 *   ./backend/yii sales/pull-cancellations 1      dry run, print only
 */
class PullCancellationsAction extends Action
{
  public function run($dryRun = 0)
  {
    \Stripe\Stripe::setEnableTelemetry(false);
    $stripe = new \Stripe\StripeClient(\Yii::$app->sys->stripe_apiKey);

    $seen = $stored = $unknown = 0;
    foreach ($stripe->subscriptions->all(['status' => 'all', 'limit' => 100])->autoPagingIterator() as $subscription) {
      $seen++;
      $details = $subscription->cancellation_details ?? null;
      if ($details === null || ($details->reason ?? null) === null) {
        continue;
      }
      $player = Player::findOne(['stripe_customer_id' => $subscription->customer]);
      if ($player === null) {
        $unknown++;
        printf("No player for customer %s (subscription %s)\n", $subscription->customer, $subscription->id);
        continue;
      }
      printf("%s %s %s %s\n", $player->username, $subscription->id, $details->reason, $details->feedback ?? '');
      $stored++;
      if (intval($dryRun)) {
        continue;
      }
      $canceledAt = ($subscription->canceled_at ?? null) !== null
        ? new Expression('FROM_UNIXTIME(:canceled_at)', [':canceled_at' => intval($subscription->canceled_at)])
        : new Expression('NOW()');
      \Yii::$app->db->createCommand()->upsert('subscription_cancellation', [
        'player_id' => $player->id,
        'subscription_id' => $subscription->id,
        'reason' => $details->reason,
        'feedback' => $details->feedback ?? null,
        'comment' => $details->comment ?? null,
        'created_at' => $canceledAt,
        'updated_at' => new Expression('NOW()'),
      ], [
        'reason' => $details->reason,
        'feedback' => $details->feedback ?? null,
        'comment' => $details->comment ?? null,
        'updated_at' => new Expression('NOW()'),
      ])->execute();
    }
    printf("%d subscriptions checked, %d with a cancellation reason%s, %d without a player\n", $seen, $stored, intval($dryRun) ? ' (dry run)' : ' stored', $unknown);
    return ExitCode::OK;
  }
}
