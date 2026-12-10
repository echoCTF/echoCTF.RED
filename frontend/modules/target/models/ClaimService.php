<?php

namespace app\modules\target\models;

use Yii;
use app\models\Player;
use app\models\PlayerTreasure;
use app\modules\target\models\TargetPlayerState as TPS;

/**
 * The flag claim, shared by the web form and the API.
 *
 * It returns a status. It never touches the session, a view or a response
 * code, the caller turns the status into a flash or a JSON answer.
 */
class ClaimService
{
  const CLAIMED = 'claimed';
  const CLAIMED_BEFORE = 'claimed_before';
  const UNKNOWN = 'unknown';
  const OWNED_BY_OTHER = 'owned_by_other';
  const NO_FINDING = 'no_finding';
  const NO_NETWORK = 'no_network';
  const NO_CLAIMS_LEFT = 'no_claims_left';
  const RATE_LIMITED = 'rate_limited';
  const LOCKED_OUT = 'locked_out';

  /**
   * Claims a flag for a player.
   *
   * Looks the code up as a static flag, then as a personal (team or player)
   * encrypted flag. A code that matches a used up flag (appears = 0) is
   * NO_CLAIMS_LEFT. A code that matches nothing goes to
   * FailedClaimHandler::handleFailedClaim().
   *
   * Every submission, right or wrong, first goes through the rate limit
   * (see rateLimited()). A limited submission is RATE_LIMITED and the code
   * is not looked up.
   *
   * @param string $code raw code the player submitted, trimmed here
   * @param Player $player the claiming player
   * @return array status (a ClaimService constant), treasure (Treasure|null),
   *   points (int|null, only for CLAIMED), message (string|null, only for NO_NETWORK)
   * @throws \Throwable when saving the claim fails
   */
  public static function claim(string $code, Player $player): array
  {
    $code = trim($code);
    if (self::rateLimited($player, $code)) {
      return self::result(self::RATE_LIMITED);
    }
    $remaining = self::lockedFor($player);
    if ($remaining > 0) {
      return self::result(self::LOCKED_OUT, null, null, null, $remaining);
    }
    $treasure = self::lookup($code, $player, false);

    if ($treasure === null) {
      $used = self::lookup($code, $player, true);
      if ($used !== null) {
        return self::result(self::NO_CLAIMS_LEFT, $used);
      }
      // Checks if the flag belongs to another player and produces the penalties and abuser records
      $status = FailedClaimHandler::handleFailedClaim($player, $code);
      self::countWrong($player, $code);
      return self::result($status);
    }

    if (PlayerTreasure::findOne(['player_id' => (int) $player->id, 'treasure_id' => $treasure->id]) !== null) {
      return self::result(self::CLAIMED_BEFORE, $treasure);
    }

    $progress = TPS::find()->where(['id' => $treasure->target_id, 'player_id' => $player->id])->exists();
    if ((Yii::$app->sys->force_findings_to_claim || $treasure->target->require_findings) && $progress === false && intval($treasure->target->getFindings()->count()) > 0) {
      Yii::$app->counters->increment('claim_no_finding');
      return self::result(self::NO_FINDING, $treasure);
    }

    try {
      Yii::$app->getModule('target')->checkNetwork($treasure->target);
    } catch (\Throwable $e) {
      return self::result(self::NO_NETWORK, $treasure, null, $e->getMessage());
    }

    Yii::$app->counters->increment('claims');
    return self::save($treasure, $player);
  }

  /**
   * The flag submission rate limit, a counter per player kept in memcache.
   *
   * Sysconfig keys, the limit is off unless claim_rate_limit is set:
   * * claim_rate_limit: submissions allowed per window.
   * * claim_rate_window: window in seconds, default 10.
   * * claim_rate_penalty: points taken once per window from a player who goes
   *   over the limit. Unset or 0 only refuses the submissions. Needs
   *   apply_abuse_penalties not turned off.
   *
   * Every submission counts, right or wrong. Submissions over the limit are
   * refused until the window ends. A player going over the limit is written
   * to the abuser table once per window, with the penalty points when there
   * are any. If memcache fails the submission is allowed.
   *
   * @param Player $player the claiming player
   * @param string $code the submitted code, used for the abuse log
   * @return bool true when the submission must be refused
   */
  private static function rateLimited(Player $player, string $code): bool
  {
    $limit = intval(Yii::$app->sys->claim_rate_limit);
    if ($limit <= 0) {
      return false;
    }
    $window = intval(Yii::$app->sys->claim_rate_window) > 0 ? intval(Yii::$app->sys->claim_rate_window) : 10;

    try {
      $memcache = Yii::$app->cache->memcache;
      $key = 'claim_rate:' . $player->id;
      if ($memcache->add($key, 1, $window)) {
        return false;
      }
      $count = $memcache->increment($key);
      if ($count === false || $count <= $limit) {
        return false;
      }

      // once per window: the offender goes in the abuse log and loses the penalty points
      if ($memcache->add('claim_rate_logged:' . $player->id, 1, $window)) {
        try {
          $points = intval(Yii::$app->sys->claim_rate_penalty);
          $penalize = $points > 0 && Yii::$app->sys->apply_abuse_penalties !== false;
          $details = ['count' => $count, 'window' => $window, 'limit' => $limit];
          if ($penalize) {
            // the stream is public, so its message does not include the flag
            FailedClaimHandler::penalize((int) $player->id, -$points, Yii::t('app', 'Submitted flags too fast: {count} submissions within {window} seconds, the limit is {limit}', $details));
          }
          FailedClaimHandler::logAbuse([
            'player_id' => (int) $player->id,
            'title' => $code,
            'body' => Yii::t('app', 'Submitted flag [{flag}] too fast: {count} submissions within {window} seconds, the limit is {limit}', ['flag' => mb_substr($code, 0, 60)] + $details),
            'reason' => 'rapid_claim',
            'model' => 'failed_claim',
            'points' => $penalize ? -$points : 0,
            'resolved' => $penalize ? 1 : 0,
          ]);
        } catch (\Throwable $e) {
          Yii::error('claim rate limit abuse log failed: ' . $e->getMessage());
        }
      }
      return true;
    } catch (\Throwable $e) {
      Yii::error('claim rate limit failed: ' . $e->getMessage());
      return false;
    }
  }

  /**
   * Seconds left of the lockout of the player's team (the player without one).
   */
  private static function lockedFor(Player $player): int
  {
    if (Yii::$app->sys->claim_lockout !== true) {
      return 0;
    }
    return max(0, intval(Yii::$app->cache->memcache->get('claim_lockout:' . self::lockoutScope($player))) - time());
  }

  /**
   * Counts a wrong flag in the sliding window and locks the team out when it
   * goes over the limit. Needs claim_lockout on and the claim_lockout_wrong,
   * claim_lockout_window and claim_lockout_duration keys set.
   */
  private static function countWrong(Player $player, string $code): void
  {
    $sys = Yii::$app->sys;
    $duration = intval($sys->claim_lockout_duration);
    $window = intval($sys->claim_lockout_window);
    $limit = intval($sys->claim_lockout_wrong);
    if ($sys->claim_lockout !== true || $duration <= 0 || $window <= 0 || $limit <= 0) {
      return;
    }
    $memcache = Yii::$app->cache->memcache;
    $scope = self::lockoutScope($player);
    $key = 'claim_lockout_wrong:' . $scope;
    $now = time();

    $times = array_filter($memcache->get($key) ?: [], fn($t) => $t > $now - $window);
    $times[] = $now;
    if (count($times) <= $limit) {
      $memcache->set($key, $times, $window);
      return;
    }

    $memcache->set('claim_lockout:' . $scope, $now + $duration, $duration);
    $memcache->delete($key);
    FailedClaimHandler::logAbuse([
      'player_id' => (int) $player->id,
      'title' => $code,
      'body' => Yii::t('app', 'Locked out for {duration} seconds after more than {limit} wrong flags within {window} seconds', ['duration' => $duration, 'limit' => $limit, 'window' => $window]),
      'reason' => 'lockout',
      'model' => 'failed_claim',
    ]);
  }

  private static function lockoutScope(Player $player): string
  {
    return $player->teamPlayer?->approved ? 'team:' . $player->teamPlayer->team_id : 'player:' . $player->id;
  }

  /**
   * Finds the treasure a code points to, as a static flag, then as a personal
   * (team or player) encrypted flag.
   *
   * @param string $code trimmed code the player submitted
   * @param Player $player the claiming player
   * @param bool $exhausted false for flags with claims left, true for used up flags (appears = 0)
   * @return Treasure|null
   */
  private static function lookup(string $code, Player $player, bool $exhausted): ?Treasure
  {
    $find = fn() => $exhausted ? Treasure::find()->exhausted() : Treasure::find()->claimable();
    $treasure = $find()->byCode($code)->one();

    if ($treasure === null && Yii::$app->sys->treasure_secret_key !== false) {
      if (Yii::$app->sys->team_encrypted_claims_allowed === true && $player->teamPlayer && $player->teamPlayer->approved) {
        $treasure = $find()->byTeamEncryptedCode($code, $player->teamPlayer->team_id)->one();
      } else {
        $treasure = $find()->byEncryptedCode($code, $player->id)->one();
      }
    }
    return $treasure;
  }

  /**
   * Inserts the PlayerTreasure row and takes one claim off the treasure.
   *
   * @param Treasure $treasure the treasure being claimed
   * @param Player $player the claiming player
   * @return array result() with CLAIMED, CLAIMED_BEFORE or NO_CLAIMS_LEFT
   * @throws \Throwable on any other failure, after the transaction is rolled back
   */
  private static function save(Treasure $treasure, Player $player): array
  {
    $transaction = Yii::$app->db->beginTransaction();
    try {
      $PT = new PlayerTreasure();
      $PT->player_id = (int) $player->id;
      $PT->treasure_id = $treasure->id;
      try {
        $saved = $PT->save();
      } catch (\yii\db\IntegrityException $e) {
        $transaction->rollBack();
        return self::result(self::CLAIMED_BEFORE, $treasure);
      }
      if ($saved && $treasure->appears !== -1 && Treasure::updateAllCounters(['appears' => -1], ['and', ['id' => $treasure->id], ['>', 'appears', 0]]) === 0) {
        $transaction->rollBack();
        return self::result(self::NO_CLAIMS_LEFT, $treasure);
      }
      $transaction->commit();
      self::heartbeat($treasure->target);
      $PT->refresh();
      return self::result(self::CLAIMED, $treasure, (int) $PT->points);
    } catch (\Throwable $e) {
      $transaction->rollBack();
      throw $e;
    }
  }

  /**
   * Touches the heartbeat of a running on-demand target so it is not shut down.
   *
   * @param Target $target the target of the claimed treasure
   * @return void
   */
  private static function heartbeat($target): void
  {
    if ($target->ondemand && $target->ondemand->state > 0) {
      $target->ondemand->updateAttributes(['heartbeat' => new \yii\db\Expression('NOW()')]);
    }
  }

  private static function result(string $status, ?Treasure $treasure = null, ?int $points = null, ?string $message = null, ?int $retry = null): array
  {
    return ['status' => $status, 'treasure' => $treasure, 'points' => $points, 'message' => $message, 'retry' => $retry];
  }
}
