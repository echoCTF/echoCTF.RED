<?php

namespace app\modules\moderation\models;

use Yii;

/**
 * A ctf-audit session bundle and its analysis.
 *
 * @property int $id
 * @property string $bundle
 * @property int $bundle_version layout version of the bundle, the column defaults to 1
 * @property int|null $player_id
 * @property int|null $target_id
 * @property string|null $started_at
 * @property string|null $ended_at
 * @property int|null $lifetime seconds from started_at to ended_at, a virtual column of the table
 * @property int|null $score
 * @property int|null $casts number of replayable casts
 * @property string|null $verdict
 * @property string|null $evidence JSON list of strings
 * @property string|null $features JSON
 * @property string|null $story JSON written by ctf-audit tools/story.py
 * @property string $review_status
 * @property string|null $analyzed_at
 *
 * @property \app\modules\frontend\models\Player $player
 * @property \app\modules\gameplay\models\Target $target
 */
class AuditSession extends \yii\db\ActiveRecord
{
  const REVIEW_STATUSES = [
    'unreviewed' => 'Unreviewed',
    'reviewed' => 'Reviewed',
    'agent' => 'Confirmed agent',
    'human' => 'Confirmed human',
    'inconclusive' => 'Inconclusive',
    'deleted' => 'Deleted',
  ];

  const VERDICTS = [
    'OK' => 'OK',
    'REVIEW' => 'REVIEW',
    'REVIEW-BLIND' => 'REVIEW-BLIND',
    'REVIEW-GAPS' => 'REVIEW-GAPS',
    'LIKELY-AGENT' => 'LIKELY-AGENT',
  ];

  public static function tableName()
  {
    return 'audit_session';
  }

  public function rules()
  {
    return [
      [['bundle'], 'required'],
      [['player_id', 'target_id', 'score', 'casts', 'bundle_version'], 'integer'],
      [['review_status'], 'in', 'range' => array_keys(self::REVIEW_STATUSES)],
    ];
  }

  /**
   * Remove the row and remember the bundle name, so `audit/import` does not import it again.
   * The bundle files are not touched.
   */
  public function purge()
  {
    $db = static::getDb();
    $trans = $db->beginTransaction();
    try {
      $db->createCommand()->upsert('audit_session_deleted', ['bundle' => $this->bundle, 'deleted_at' => date('Y-m-d H:i:s')])->execute();
      $this->delete();
      // the pair is not merged again, it is removed only when it has no session left
      if ($this->player_id !== null && $this->target_id !== null
        && !static::find()->where(['player_id' => $this->player_id, 'target_id' => $this->target_id])->exists()) {
        AuditPair::deleteAll(['player_id' => $this->player_id, 'target_id' => $this->target_id]);
      }
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      throw $e;
    }
  }

  /**
   * The pair of the player and the target is merged again (AuditPair) when the session was analyzed
   * again, got another player or target, or was restored. Setting it as deleted does not merge the pair again.
   */
  public function afterSave($insert, $changedAttributes)
  {
    parent::afterSave($insert, $changedAttributes);
    // changedAttributes has the old values
    $restored = ($changedAttributes['review_status'] ?? null) === 'deleted';
    if ($restored || array_intersect(['analyzed_at', 'player_id', 'target_id'], array_keys($changedAttributes))) {
      AuditPair::markStale($this->player_id, $this->target_id);
      AuditPair::markStale($changedAttributes['player_id'] ?? $this->player_id, $changedAttributes['target_id'] ?? $this->target_id);
    }
  }

  /**
   * @return bool true when the bundle was deleted by a moderator
   */
  public static function isPurged($bundle)
  {
    return (new \yii\db\Query())->from('audit_session_deleted')->where(['bundle' => $bundle])->exists(static::getDb());
  }

  public function getPlayer()
  {
    return $this->hasOne(\app\modules\frontend\models\Player::class, ['id' => 'player_id']);
  }

  public function getTarget()
  {
    return $this->hasOne(\app\modules\gameplay\models\Target::class, ['id' => 'target_id']);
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
   * @return array[] what is behind each evidence line, in the same order as getEvidenceList(): null or
   * ['kind' => string, 'total' => int, 'items' => [['t' => ns, 'text' => string, 'note' => ?string]]]
   */
  public function getEvidenceDetails()
  {
    $d = $this->featureData['evidence_details'] ?? [];
    return is_array($d) ? $d : [];
  }

  /**
   * @return array the story of the session, see ctf-audit tools/story.py; empty when there is none
   */
  public function getStoryData()
  {
    $j = json_decode((string)$this->story, true);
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
   * @return array analyzer features
   */
  public function getFeatureData()
  {
    $j = json_decode((string)$this->features, true);
    return is_array($j) ? $j : [];
  }
}
