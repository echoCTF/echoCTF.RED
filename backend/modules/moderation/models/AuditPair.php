<?php

namespace app\modules\moderation\models;

use yii\db\Query;

/**
 * The sessions of one player on one target merged and analyzed as one, by `backend audit/import`.
 * There is a row for every pair with a session that is not set as deleted.
 *
 * @property int $id
 * @property int $player_id
 * @property int $target_id
 * @property int $sessions
 * @property string $started_at
 * @property string $ended_at
 * @property int $score
 * @property string $verdict
 * @property string $review_status
 * @property string $evidence
 * @property string $features
 * @property string $story
 * @property string $summary
 * @property int $stale
 * @property string $analyzed_at
 * @property int|null $merged_session_id id of the newest session of the last merge
 * @property int|null $reviewed_session_id id of the newest session merged when the review status was set, null while unreviewed
 * @property int|null $new_bundles number of sessions added after the review status was set, only filled by the pairs grid
 */
class AuditPair extends \yii\db\ActiveRecord
{
  public static function tableName()
  {
    return 'audit_pair';
  }

  /** @var int|null filled by AuditPairSearch */
  public $new_bundles;

  public function getPlayer()
  {
    return $this->hasOne(\app\modules\frontend\models\Player::class, ['id' => 'player_id']);
  }

  public function getTarget()
  {
    return $this->hasOne(\app\modules\gameplay\models\Target::class, ['id' => 'target_id']);
  }

  /**
   * @return AuditSession[] the sessions merged in the pair, in the order they started
   */
  public function getMergedSessions()
  {
    return static::sessionsOf($this->player_id, $this->target_id)->orderBy(['started_at' => SORT_ASC, 'id' => SORT_ASC])->all();
  }

  /**
   * Set the review status of the pair, and remember the sessions that the moderator had in front of them.
   * Sessions that come after them are new bundles (getNewSessions()).
   */
  public function markReviewed($status)
  {
    $this->updateAttributes([
      'review_status' => $status,
      'reviewed_session_id' => $status === 'unreviewed' ? null : $this->merged_session_id,
    ]);
  }

  /**
   * @return AuditSession[] the sessions added after the review status of the pair was set, in the order they started
   */
  public function getNewSessions()
  {
    if ($this->reviewed_session_id === null) {
      return [];
    }
    return static::sessionsOf($this->player_id, $this->target_id)->andWhere(['>', 'id', $this->reviewed_session_id])
      ->orderBy(['started_at' => SORT_ASC, 'id' => SORT_ASC])->all();
  }

  /**
   * @return \yii\db\ActiveQuery the sessions of a player on a target that take part in the merge
   */
  public static function sessionsOf($playerId, $targetId)
  {
    return AuditSession::find()->where(['player_id' => $playerId, 'target_id' => $targetId])
      ->andWhere(['<>', 'review_status', 'deleted'])->andWhere(['not', ['analyzed_at' => null]]);
  }

  /**
   * Merge the pair again at the next `audit/import`, when it has a row.
   */
  public static function markStale($playerId, $targetId)
  {
    if ($playerId !== null && $targetId !== null) {
      static::updateAll(['stale' => 1], ['player_id' => $playerId, 'target_id' => $targetId]);
    }
  }

  /**
   * Merge the pairs of the sessions again at the next `audit/import`.
   * @param int[] $ids ids of audit sessions
   */
  public static function markStaleOf(array $ids)
  {
    if ($ids) {
      $pairs = (new Query())->select(['player_id', 'target_id'])->distinct()->from('audit_session')
        ->where(['id' => $ids])->andWhere(['not', ['player_id' => null]])->andWhere(['not', ['target_id' => null]])->all();
      foreach ($pairs as $p) {
        static::markStale($p['player_id'], $p['target_id']);
      }
    }
  }

  /**
   * @return array[] the pairs `audit/import` merges: the stale ones, and the ones with a session and no row yet
   */
  public static function toMerge()
  {
    $stale = (new Query())->select(['player_id', 'target_id'])->from('audit_pair')->where(['stale' => 1])->all();
    $missing = (new Query())->select(['s.player_id', 's.target_id'])->from(['s' => 'audit_session'])
      ->leftJoin(['p' => 'audit_pair'], 'p.player_id = s.player_id AND p.target_id = s.target_id')
      ->where(['p.id' => null])->andWhere(['not', ['s.player_id' => null]])->andWhere(['not', ['s.target_id' => null]])
      ->andWhere(['<>', 's.review_status', 'deleted'])->andWhere(['not', ['s.analyzed_at' => null]])
      ->groupBy(['s.player_id', 's.target_id'])->all();
    return array_merge($stale, $missing);
  }

  /**
   * @return string[] analyzer evidence lines
   */
  public function getEvidenceList()
  {
    $j = json_decode((string)$this->evidence, true);
    return is_array($j) ? $j : [];
  }

  /**
   * @return array[] what is behind each evidence line, see AuditSession::getEvidenceDetails()
   */
  public function getEvidenceDetails()
  {
    $d = $this->featureData['evidence_details'] ?? [];
    return is_array($d) ? $d : [];
  }

  /**
   * @return array the story of the pair, see ctf-audit tools/story.py --merge
   */
  public function getStoryData()
  {
    $j = json_decode((string)$this->story, true);
    return is_array($j) ? $j : [];
  }

  /**
   * @return array the summary of the pair, see ctf-audit tools/summary.py --merge
   */
  public function getSummaryData()
  {
    $j = json_decode((string)$this->summary, true);
    return is_array($j) ? $j : [];
  }

  /**
   * @return int|null how many different kinds of evidence make the score (the lines that say pacing was not judged are not
   *   evidence), null when the analysis has no kinds
   */
  public function getEvidenceTypes()
  {
    $kinds = $this->featureData['evidence_kinds'] ?? null;
    return is_array($kinds) ? count(array_unique(array_diff($kinds, ['none']))) : null;
  }

  /**
   * @return array analyzer features, with the sessions and the restarts of the merge
   */
  public function getFeatureData()
  {
    $j = json_decode((string)$this->features, true);
    return is_array($j) ? $j : [];
  }
}
