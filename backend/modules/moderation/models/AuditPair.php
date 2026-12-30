<?php

namespace app\modules\moderation\models;

use Yii;
use yii\db\Query;
use app\components\AuditWriteups;

/**
 * The sessions of one player on one target merged and analyzed as one, by `backend audit/import`.
 * There is a row for every pair with a session. A pair whose sessions are all set as deleted keeps its row,
 * with the review status deleted.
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
 * @property int|null $llm_provider_id the provider `backend audit/judge` asks about the pair, null when it is not queued
 * @property string|null $evidence_types the kinds of evidence of the score, comma separated
 * @property int|null $commands the commands the player submitted
 * @property string|null $writeup_matches the commands that are also in a writeup of the target, JSON; null when there are none
 * @property int|null $merged_session_id id of the newest session of the last merge
 * @property int|null $reviewed_session_id id of the newest session merged when the review status was set, null while unreviewed
 */
class AuditPair extends \yii\db\ActiveRecord
{
  public static function tableName()
  {
    return 'audit_pair';
  }

  /** @var int|null total seconds of the sessions of the pair, filled by AuditPairSearch */
  public $lifetime;

  /** @var int|null 1 when the player got the headshot of the target, filled by AuditReviewSearch */
  public $headshot;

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
   * @return int[] the ids of the sessions of the pair that are not deleted
   */
  public function keptSessionIds()
  {
    return AuditSession::find()->select('id')->where(['player_id' => $this->player_id, 'target_id' => $this->target_id])
      ->andWhere(['<>', 'review_status', 'deleted'])->column();
  }

  /**
   * Set the review status of the pair and of its sessions that are not deleted.
   */
  public function review($status)
  {
    AuditSession::updateAll(['review_status' => $status], ['id' => $this->keptSessionIds()]);
    $this->markReviewed($status);
  }

  /**
   * @return int the sysconfig audit_review_min_commands, 0 when it is not set
   */
  public static function minCommands()
  {
    return (int)Yii::$app->sys->audit_review_min_commands;
  }

  /**
   * Does a new session send its pair back to review: it is flagged on its own and has at least minCommands() commands
   * @param string $verdict of the session
   * @param int|null $commands of the session, null when the analysis does not have it
   * @return bool
   */
  public static function reopens($verdict, $commands)
  {
    return $verdict !== 'OK' && ($commands === null || $commands >= static::minCommands());
  }

  /**
   * A new session of the pair was imported: the pair is to be reviewed again. reviewed_session_id is kept,
   * so the new sessions are still shown as new (getNewSessions()).
   */
  public static function unreview($playerId, $targetId)
  {
    if ($playerId !== null && $targetId !== null) {
      static::updateAll(['review_status' => 'unreviewed'], ['player_id' => $playerId, 'target_id' => $targetId]);
    }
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
   * @return array[] the pairs `audit/import` merges: the stale ones, and the ones with a session and no row yet,
   * without the suspended and deleted players
   */
  public static function toMerge()
  {
    $stale = AuditSession::leaveOutSuspended((new Query())->select(['player_id', 'target_id'])->from('audit_pair')->where(['stale' => 1]))->all();
    $missing = AuditSession::leaveOutSuspended((new Query())->select(['s.player_id', 's.target_id'])->from(['s' => 'audit_session'])
      ->leftJoin(['p' => 'audit_pair'], 'p.player_id = s.player_id AND p.target_id = s.target_id')
      ->where(['p.id' => null])->andWhere(['not', ['s.player_id' => null]])->andWhere(['not', ['s.target_id' => null]])
      ->andWhere(['<>', 's.review_status', 'deleted'])->andWhere(['not', ['s.analyzed_at' => null]]), 's.player_id')
      ->groupBy(['s.player_id', 's.target_id'])->all();
    return array_merge($stale, $missing);
  }

  /**
   * Save the kinds of evidence of the score in evidence_types, as the evidence lines are shown.
   * checkWriteups() adds `writeup` again, so it is kept here.
   */
  public function saveEvidenceTypes()
  {
    $types = AuditSession::pasteSplit($this->evidenceList, $this->featureData, $this->storyData)['types'];
    if (in_array('writeup', explode(', ', (string)$this->evidence_types), true)) {
      array_unshift($types, 'writeup');
    }
    $this->updateAttributes(['evidence_types' => $types ? substr(implode(', ', $types), 0, 255) : null]);
  }

  /**
   * Compare the commands of the pair with the approved writeups that other players wrote for the target, when
   * the player has the headshot and did not activate the writeups. The result is saved on the pair, with
   * `writeup` in its evidence types when there are matches.
   * @return int how many commands matched
   */
  public function checkWriteups()
  {
    $key = ['player_id' => $this->player_id, 'target_id' => $this->target_id];
    $matches = [];
    if ((new Query())->from('headshot')->where($key)->exists() && !(new Query())->from('player_target_help')->where($key)->exists()) {
      // the id of a writeup of a target is its author
      $writeups = (new Query())->select(['id' => 'player_id', 'content'])->from('writeup')
        ->where(['target_id' => $this->target_id, 'approved' => 1])->andWhere(['<>', 'player_id', $this->player_id])->all();
      $story = json_decode((string)$this->story, true);
      $matches = AuditWriteups::matches((array)($story['commands'] ?? []), $writeups);
    }
    $types = array_diff(array_filter(explode(', ', (string)$this->evidence_types)), ['writeup']);
    if ($matches) {
      array_unshift($types, 'writeup');
    }
    $this->updateAttributes([
      'writeup_matches' => $matches ? json_encode($matches, JSON_INVALID_UTF8_SUBSTITUTE) : null,
      'evidence_types' => $types ? substr(implode(', ', $types), 0, 255) : null,
    ]);
    return count(array_unique(array_column($matches, 'command')));
  }

  /**
   * @return array[] the matches of checkWriteups(), {t, src, command, writeup, line} each
   */
  public function getWriteupMatchList()
  {
    $j = json_decode((string)$this->writeup_matches, true);
    return is_array($j) ? $j : [];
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
    return AuditSession::evidenceDetailsOf($this->featureData);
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
   * @return array[] what the percentage of an evidence line counts, see AuditSession::evidenceOf()
   */
  public function getEvidenceOf()
  {
    return AuditSession::evidenceOf($this->evidenceList, $this->featureData);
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
