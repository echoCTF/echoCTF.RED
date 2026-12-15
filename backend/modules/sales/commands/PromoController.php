<?php

namespace app\modules\sales\commands;

use yii\console\Controller;
use yii\console\ExitCode;
use app\modules\sales\components\PromoGenerator;
use app\modules\sales\models\PromoCampaign;

/**
 * Promo campaign operations (Sales, Promo Campaigns of the backend).
 */
class PromoController extends Controller
{
  /**
   * Generate the single use Stripe promotion codes of a promo campaign.
   * The first run creates the Stripe coupon, then every player in the result of the
   * saved query of the campaign gets one code, players that already have one are skipped.
   * The campaign page has the same as its Generate codes button, which leaves
   * large campaigns to the cron sales/generate-pending-promo.
   *
   * @param int $id the id of the campaign
   * @param int $dryRun 1 only prints the players that would get a code
   */
  public function actionGenerate($id, $dryRun = 0)
  {
    $dryRun = (bool) intval($dryRun);
    $campaign = PromoCampaign::findOne(intval($id));
    if ($campaign === null) {
      $this->stderr("No such campaign\n");
      return ExitCode::DATAERR;
    }
    $result = (new PromoGenerator())->generate($campaign, $dryRun, function ($line) {
      $this->stdout($line . "\n");
    });
    if (is_string($result)) {
      $this->stderr($result . "\n");
      return ExitCode::DATAERR;
    }
    $this->stdout(sprintf("%s: %d codes %s, %d players already had one, %d usernames not found, %d failed\n", $campaign->name, $result['created'], $dryRun ? 'would be created' : 'created', $result['skipped'], $result['missing'], $result['failed']));
    return $result['failed'] ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
  }
}
