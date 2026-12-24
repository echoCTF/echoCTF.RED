<?php

namespace app\modules\sales\commands;

use yii\console\Controller;
use yii\helpers\Console;
use app\modules\sales\models\Product;
use app\modules\sales\models\PlayerProduct;
use app\modules\sales\models\PlayerSubscription;
use app\modules\activity\models\PlayerDisconnectQueue;
use app\modules\sales\models\PlayerPaymentHistory;
use app\modules\sales\models\PlayerCustomerSearch as PlayerCustomer;
use yii\base\UserException;

/**
 * Perform Stripe/Sales related cron operations.
 */
class CronController extends Controller
{
  public function actions()
  {
    return [
      // ./backend/yii sales/push-products catalog.json [dryRun] [prune]
      'push-products' => PushProductsAction::class,
      // ./backend/yii sales/create-portal <product_id>
      'create-portal' => CreatePortalAction::class,
      // ./backend/yii sales/export-products [file]
      'export-products' => ExportProductsAction::class,
      // ./backend/yii sales/pull-cancellations [dryRun]
      'pull-cancellations' => PullCancellationsAction::class,
    ];
  }

  /**
   * Find subscriptions that have expired for more than 24 hours (sub_vip expire immediately) and clean them up
   * Connected players are queued for a VPN disconnect (see vpn/process-disconnect-queue)
   *
   * This operation is supposed to be run on the VPN Server
   */
  public function actionExpireSubscriptions($active = null, $interval = 1440)
  {
    $playerSubs = PlayerSubscription::find()->expired($interval);
    // Without an argument process both active and inactive subscriptions
    if ($active !== null)
      $playerSubs->active(intval($active));

    foreach ($playerSubs->all() as $rec) {
      $transaction = \Yii::$app->db->beginTransaction();
      try {
        if ($rec->StripeCompare(true) !== true) {
          printf("Stripe do not agree: %s %s => %s\n", $rec->player->username, $rec->player->email, $rec->subscription_id);
          if ($rec->StripeSync() === false) {
            printf("Failed to sync and update: %s %s => %s\n", $rec->player->username, $rec->player->email, $rec->subscription_id);
            throw new UserException(\Yii::t('app', 'Subscription {subscription} not in sync with Stripe!', ['subscription' => $rec->subscription_id]));
          }
        } else {
          if ($rec->active)
            printf("Expiring: %s %s => %s / %s\n", $rec->player->username, $rec->player->email, $rec->subscription_id, \Yii::$app->formatter->asRelativeTime($rec->ending));
          else
            printf("Inactive: %s %s => %s / %s\n", $rec->player->username, $rec->player->email, $rec->subscription_id, \Yii::$app->formatter->asRelativeTime($rec->ending));

          if ($rec->product && $rec->active) {
            $p=$rec->player;
            $p->notify('swal:info',\Yii::t('app', 'Your subscription has expired'),\Yii::t('app', 'We\'re sorry to let you know that your ' . $rec->product->name . ' subscription has expired. Feel free to re-subscribe at any time.'));
            $rec->cancel();
          } else {
            // Only the networks of this subscription, not ones the player has from elsewhere
            $rec->cancel();
          }

          $player = $rec->player;
          if ($player->last !== null && $player->last->vpn_local_address !== null && $player->disconnectQueue === null) {
            $dq = new PlayerDisconnectQueue();
            $dq->player_id = $player->id;
            if (!$dq->save())
              throw new UserException(\Yii::t('app', 'Failed to queue VPN disconnect for {username}', ['username' => $player->username]));
          }

          $rec->delete();
        }
        $transaction->commit();
      } catch (\Throwable $e) {
        $transaction->rollBack();
        echo "Rolling back: ", $e->getMessage(), "\n";
      }
    }
  }

  /**
   * Fetch stripe customers details
   */
  public function actionStripeImport()
  {
    echo "Importing Player Customers\n";
    PlayerCustomer::FetchStripe();
    echo "Importing Products\n";
    Product::FetchStripe();
    echo "Importing Player subscriptions\n";
    PlayerSubscription::FetchStripe();
    echo "Importing Payments\n";
    PlayerPaymentHistory::FetchStripePayments();
    echo "Importing Refunds\n";
    PlayerPaymentHistory::FetchStripeRefunds();
  }

  /**
   * Fetch stripe customers details
   */
  public function actionStripeImportProducts()
  {
    echo "Importing Products\n";
    Product::FetchStripe();
  }

  /**
   * Delete Expired subscriptions
   */
  public function actionDeleteInactive()
  {
    $transaction = \Yii::$app->db->beginTransaction();
    try {
      echo "Deleting expired subscriptions\n";
      echo "Deleted " . PlayerSubscription::DeleteInactive() . " subscriptions\n";
      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();
      echo "Failed to delete inactive subscriptions " . $e->getMessage() . "\n";
    }
  }
  /**
   * Expire Player Products taking care of cases where instances
   * or private networks are assigned to them.
   */
  public function actionExpiredPlayerProducts()
  {
    foreach (PlayerProduct::find()->expired()->all() as $pp) {
      $notification_title = \Yii::t('app', '{product_name} expired', ['product_name' => $pp->product->name]);
      $notification_body = \Yii::t('app', 'Your {product_name} has expired. Feel free to get a new one any time. Thank you for your support!', ['product_name' => $pp->product->name]);
      $player = $pp->player; // Get a copy of the player model

      if (isset($pp->metadataObj->private_network_id) && ($pn = \app\modules\infrastructure\models\PrivateNetwork::findOne(intval($pp->metadataObj->private_network_id))) !== null) {
        // Targets that never started (no server) are marked too, so they count as shut down and target-ops stops starting them
        $updatedRecords = \app\modules\infrastructure\models\PrivateNetworkTarget::updateAll(['state' => 2], [
          'and',
          ['!=', 'state', 2],
          ['=', 'private_network_id', intval($pp->metadataObj->private_network_id)]
        ]);
        $totalRecords = \app\modules\infrastructure\models\PrivateNetworkTarget::find()->andWhere(['state' => 2, 'server_id' => null, 'private_network_id' => intval($pp->metadataObj->private_network_id)])->count();

        if ($totalRecords === count($pn->privateTargets)) {
          if ($pp->delete() && $pn->delete()) // Delete the player product
            $player->notify('swal:info', $notification_title, $notification_body); // notify player
          else
            throw new UserException('Failed to delete Player Product or Private Network.');
        }
      } else {
        $spins = $pp->price ? intval(json_decode((string) $pp->price->metadata)->spins ?? 0) : 0;
        if ($pp->delete()) { // Delete the player product
          // Take back the spins the pack added
          if ($spins > 0 && $player->playerSpin)
            $player->playerSpin->updateAttributes(['perday' => new \yii\db\Expression('GREATEST(:base, perday - :spins)', [':base' => intval(\Yii::$app->sys->spins_per_day), ':spins' => $spins])]);
          $player->notify('swal:info', $notification_title, $notification_body); // notify player
        } else
          throw new UserException('Failed to delete Player Product.');
      }
    }
  }

  /**
   * Retrieve all payments from Stripe
   */
  public function actionStripeImportPayments()
  {
    $transaction = \Yii::$app->db->beginTransaction();
    try {
      echo "Importing Payments\n";
      PlayerPaymentHistory::FetchStripePayments();
      PlayerPaymentHistory::FetchStripeRefunds();
      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();
      echo "Failed to import payments history: " . $e->getMessage() . "\n";
    }
  }
  /**
   * Retrieve all refunds from Stripe
   */
  public function actionStripeImportRefunds()
  {
    $transaction = \Yii::$app->db->beginTransaction();
    try {
      echo "Importing Refunds\n";
      PlayerPaymentHistory::FetchStripeRefunds();
      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();
      echo "Failed to import refunds: " . $e->getMessage() . "\n";
    }
  }

  /**
   * Generate the promo codes of the campaigns that wait for it, for the crontab.
   * The Generate codes button of a campaign page queues a campaign with more
   * codes than fit in a web request. Each queued campaign gets a code for the
   * players that have none, the ones that have one are skipped. A campaign is
   * taken off the queue when none failed, a campaign with failures stays queued
   * and the next run tries the players that still have no code. Nothing is printed
   * when nothing is queued.
   *
   * @param int $dryRun 1 only prints the players that would get a code
   */
  public function actionGeneratePendingPromo($dryRun = 0)
  {
    $dryRun = (bool) intval($dryRun);
    $failed = 0;
    foreach (\app\modules\sales\models\PromoCampaign::findQueued() as $campaign) {
      $result = (new \app\modules\sales\components\PromoGenerator())->generate($campaign, $dryRun, function ($line) use ($campaign) {
        $this->stdout($campaign->name . ': ' . $line . "\n");
      });
      if ($result === \app\modules\sales\components\PromoGenerator::BUSY) {
        continue;
      }
      if (is_string($result)) {
        $this->stderr($campaign->name . ': ' . $result . "\n");
        $failed++;
        continue;
      }
      $this->stdout(sprintf("%s: %d codes %s, %d players already had one, %d players not found, %d failed\n", $campaign->name, $result['created'], $dryRun ? 'would be created' : 'created', $result['skipped'], $result['missing'], $result['failed']));
      if ($result['failed']) {
        $failed++;
      } elseif (!$dryRun) {
        $campaign->updateAttributes(['generate_queued_at' => null]);
      }
    }

    return $failed ? \yii\console\ExitCode::UNSPECIFIED_ERROR : \yii\console\ExitCode::OK;
  }
}
