<?php

namespace app\modules\sales\components;

use yii\db\Expression;
use yii\db\Query;
use app\modules\sales\models\PromoCampaign;

/**
 * Creates the Stripe coupon of a promo campaign and one single use Stripe
 * promotion code, `<NAME>-<6 random characters>`, for each player in the result
 * of its saved query. Players that already have a code are skipped, so it can be
 * run again when the list changed or after a failure.
 *
 * Used by the console command `promo/generate` and by the Generate button
 * of the campaign page.
 */
class PromoGenerator
{
  /** @var string characters of the random part of a code, without 0 O 1 I */
  const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

  /** @var int tries to find a code that Stripe does not know yet */
  const CODE_TRIES = 5;

  /**
   * @param PromoCampaign $campaign
   * @param bool $dryRun when true nothing is sent to Stripe or stored
   * @param callable|null $log called with each message line
   * @return array|string counts `created`, `skipped`, `missing`, `failed`, or an error message
   */
  public function generate(PromoCampaign $campaign, $dryRun = false, $log = null)
  {
    $log = $log ?: function ($line) {
    };
    $queries = PromoCampaign::savedQueries();
    if (!isset($queries[$campaign->query_id])) {
      return sprintf('The saved query %s of the campaign does not exist', $campaign->query_id);
    }
    $rows = \Yii::$app->db->createCommand($queries[$campaign->query_id]['sql'])->queryAll();
    $counts = ['created' => 0, 'skipped' => 0, 'missing' => 0, 'failed' => 0];
    if (!$rows) {
      return $counts;
    }
    if (!array_key_exists('username', $rows[0])) {
      return sprintf('The saved query %s has no username column', $campaign->query_id);
    }

    $have = array_flip((new Query())->select('player_id')->from('promo_code')->where(['campaign_id' => $campaign->id])->column());
    $stripe = null;
    if (!$dryRun) {
      \Stripe\Stripe::setEnableTelemetry(false);
      $stripe = new \Stripe\StripeClient(\Yii::$app->sys->stripe_apiKey);
      if (!$campaign->stripe_coupon_id) {
        $campaign->stripe_coupon_id = $this->createCoupon($stripe, $campaign);
        $campaign->updateAttributes(['stripe_coupon_id' => $campaign->stripe_coupon_id, 'updated_at' => new Expression('NOW()')]);
        $log(sprintf('Created the Stripe coupon %s', $campaign->stripe_coupon_id));
      }
    }

    $seen = [];
    foreach ($rows as $row) {
      $username = (string) $row['username'];
      if (isset($seen[$username])) {
        continue;
      }
      $seen[$username] = true;
      $playerId = (new Query())->select('id')->from('player')->where(['username' => $username])->scalar();
      if ($playerId === false) {
        $counts['missing']++;
        $log(sprintf('No player %s', $username));
        continue;
      }
      if (isset($have[$playerId])) {
        $counts['skipped']++;
        continue;
      }
      if ($dryRun) {
        $log(sprintf('Would create a code for %s', $username));
        $counts['created']++;
        continue;
      }
      try {
        [$code, $promotionId] = $this->createPromotionCode($stripe, $campaign, (int) $playerId);
        \Yii::$app->db->createCommand()->insert('promo_code', [
          'campaign_id' => $campaign->id,
          'player_id' => $playerId,
          'code' => $code,
          'stripe_promotion_code_id' => $promotionId,
          'created_at' => new Expression('NOW()'),
        ])->execute();
        $counts['created']++;
      } catch (\Throwable $e) {
        $counts['failed']++;
        $log(sprintf('Failed for %s: %s', $username, $e->getMessage()));
      }
    }

    return $counts;
  }

  /**
   * @param \Stripe\StripeClient $stripe
   * @param PromoCampaign $campaign
   * @return string the id of the new coupon
   */
  public function createCoupon($stripe, PromoCampaign $campaign)
  {
    $params = [
      'percent_off' => (float) $campaign->percent_off,
      'duration' => 'once',
      'name' => mb_substr('echoCTF ' . $campaign->name, 0, 40),
      'metadata' => ['campaign' => $campaign->name],
    ];
    if ($campaign->expires_at) {
      $params['redeem_by'] = strtotime($campaign->expires_at . ' UTC');
    }
    if ($campaign->product_ids) {
      $params['applies_to'] = ['products' => explode(',', $campaign->product_ids)];
    }
    return $stripe->coupons->create($params)->id;
  }

  /**
   * Creates the promotion code of one player at Stripe, with a new random code
   * when Stripe already has the one that was tried.
   *
   * @param \Stripe\StripeClient $stripe
   * @param PromoCampaign $campaign
   * @param int $playerId
   * @return array the code and the id of the Stripe promotion code
   * @throws \Stripe\Exception\ApiErrorException
   */
  public function createPromotionCode($stripe, PromoCampaign $campaign, $playerId)
  {
    for ($try = 1; ; $try++) {
      $code = static::randomCode($campaign->name);
      $params = [
        'code' => $code,
        'max_redemptions' => 1,
        'metadata' => ['campaign' => $campaign->name, 'player_id' => (string) $playerId],
      ];
      if ($campaign->expires_at) {
        $params['expires_at'] = strtotime($campaign->expires_at . ' UTC');
      }
      try {
        try {
          $promotion = $stripe->promotionCodes->create($params + ['promotion' => ['type' => 'coupon', 'coupon' => $campaign->stripe_coupon_id]]);
        } catch (\Stripe\Exception\InvalidRequestException $e) {
          // an API version before the `promotion` parameter takes the coupon directly
          if (!preg_match('/(unknown|unrecognized).*promotion/i', $e->getMessage())) {
            throw $e;
          }
          $promotion = $stripe->promotionCodes->create($params + ['coupon' => $campaign->stripe_coupon_id]);
        }
        return [$code, $promotion->id];
      } catch (\Stripe\Exception\InvalidRequestException $e) {
        if ($try >= static::CODE_TRIES || !preg_match('/code/i', $e->getMessage()) || !preg_match('/exist|already|unique/i', $e->getMessage())) {
          throw $e;
        }
      }
    }
  }

  /**
   * @param string $prefix the name of the campaign
   * @return string for example JUN-EMAIL-A-K7Q2XM
   */
  public static function randomCode($prefix)
  {
    $suffix = '';
    for ($i = 0; $i < 6; $i++) {
      $suffix .= static::ALPHABET[random_int(0, strlen(static::ALPHABET) - 1)];
    }
    return $prefix . '-' . $suffix;
  }
}
