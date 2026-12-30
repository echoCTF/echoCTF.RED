<?php

namespace app\modules\moderation\models;

use yii\db\Expression;

/**
 * What the sessions of more than one bundle show together, written by `backend audit/compare`
 * from the result of ctf-audit: two players on one target (similar), or one player (parallel).
 * A match has its own review status, so one found after its sessions were reviewed is still new.
 *
 * @property int $id
 * @property string $kind
 * @property int $player_id
 * @property int|null $player_b_id
 * @property int|null $target_id
 * @property string $bundles the bundle names of the match, JSON
 * @property int $nbundles
 * @property int|null $shared
 * @property int|null $overlap percent
 * @property string|null $figures [name, value] pairs, JSON
 * @property string|null $commands the commands the players share, JSON
 * @property string $review_status
 * @property string $created_at
 * @property string $updated_at when the match last changed
 */
class AuditMatch extends \yii\db\ActiveRecord
{
  const KINDS = ['similar' => 'Similar players', 'parallel' => 'Parallel work'];
  const REVIEW_STATUSES = ['unreviewed' => 'Unreviewed', 'confirmed' => 'Confirmed', 'dismissed' => 'Dismissed'];

  public static function tableName()
  {
    return 'audit_match';
  }

  public function getPlayer()
  {
    return $this->hasOne(\app\modules\frontend\models\Player::class, ['id' => 'player_id']);
  }

  public function getPlayerB()
  {
    return $this->hasOne(\app\modules\frontend\models\Player::class, ['id' => 'player_b_id']);
  }

  public function getTarget()
  {
    return $this->hasOne(\app\modules\gameplay\models\Target::class, ['id' => 'target_id']);
  }

  /**
   * @return string[]
   */
  public function getBundleList()
  {
    return (array)json_decode((string)$this->bundles, true);
  }

  /**
   * @return array[] [name, value] pairs
   */
  public function getFigureList()
  {
    return (array)json_decode((string)$this->figures, true);
  }

  /**
   * @return string[]
   */
  public function getCommandList()
  {
    return (array)json_decode((string)$this->commands, true);
  }

  /**
   * Bring the table up to date with the matches of a comparison of all the bundles. A new match is
   * unreviewed, a reviewed one that got a new bundle is unreviewed again, an unreviewed one that was
   * not found is removed and a reviewed one that was not found is kept.
   * @param array[] $matches the matches of compare.py
   * @return array how many matches are new, changed, reopened and removed
   */
  public static function sync(array $matches)
  {
    $stats = ['new' => 0, 'changed' => 0, 'reopened' => 0, 'removed' => 0];
    $seen = [];
    foreach ($matches as $m) {
      $key = [
        'kind' => (string)$m['kind'],
        'player_id' => (int)$m['players'][0],
        'player_b_id' => isset($m['players'][1]) ? (int)$m['players'][1] : null,
        'target_id' => $m['target'] === null ? null : (int)$m['target'],
      ];
      $match = static::findOne($key);
      $new = $match === null;
      if ($new) {
        $match = new static($key + ['review_status' => 'unreviewed', 'created_at' => new Expression('NOW()')]);
      }
      $added = $new ? [] : array_diff($m['bundles'], $match->bundleList);
      $match->bundles = json_encode(array_values($m['bundles']));
      $match->nbundles = count($m['bundles']);
      $match->shared = $m['shared'] === null ? null : (int)$m['shared'];
      $match->overlap = $m['overlap'] === null ? null : (int)$m['overlap'];
      $match->figures = json_encode($m['figures'], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
      $match->commands = json_encode($m['commands'], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
      if ($added && $match->review_status !== 'unreviewed') {
        $match->review_status = 'unreviewed';
        $stats['reopened']++;
      }
      if ($new || $match->getDirtyAttributes()) {
        $match->updated_at = new Expression('NOW()');
        $match->save(false);
        $stats[$new ? 'new' : 'changed']++;
      }
      $seen[] = (int)$match->id;
    }
    $stats['removed'] = static::deleteAll(['and', ['review_status' => 'unreviewed'], ['not in', 'id', $seen]]);
    return $stats;
  }

  /**
   * @param string $alias of the table, with its dot
   * @return \yii\db\ActiveQuery the matches without a suspended or deleted player
   */
  public static function ofPlayers($alias = '')
  {
    return AuditSession::leaveOutSuspended(AuditSession::leaveOutSuspended(static::find(), $alias . 'player_id'), $alias . 'player_b_id');
  }

  /**
   * @param int[] $skip ids of matches to leave out
   * @return static|null the next unreviewed match, the last changed first
   */
  public static function nextInQueue(array $skip = [])
  {
    return static::ofPlayers()->andWhere(['review_status' => 'unreviewed'])->andFilterWhere(['not in', 'id', $skip])
      ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_ASC])->limit(1)->one();
  }
}
