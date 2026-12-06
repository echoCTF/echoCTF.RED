<?php

namespace app\modules\moderation\models;

use Yii;

/**
 * A ctf-audit session bundle and its analysis.
 *
 * @property int $id
 * @property string $bundle
 * @property int|null $player_id
 * @property int|null $target_id
 * @property string|null $started_at
 * @property string|null $ended_at
 * @property int|null $score
 * @property int|null $casts number of replayable casts
 * @property string|null $verdict
 * @property string|null $evidence JSON list of strings
 * @property string|null $features JSON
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
      [['player_id', 'target_id', 'score', 'casts'], 'integer'],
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
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      throw $e;
    }
  }

  /**
   * @return bool true when the bundle was deleted by a moderator
   */
  public static function isPurged($bundle)
  {
    return (new \yii\db\Query())->from('audit_session_deleted')->where(['bundle' => $bundle])->exists(static::getDb());
  }

  /**
   * @return string|null time from started_at to ended_at as 1h 02m 03s, null when either is missing
   */
  public function getLifetime()
  {
    if ($this->started_at === null || $this->ended_at === null) {
      return null;
    }
    $s = max(0, strtotime($this->ended_at) - strtotime($this->started_at));
    if ($s >= 3600) {
      return sprintf('%dh %02dm %02ds', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60);
    }
    if ($s >= 60) {
      return sprintf('%dm %02ds', intdiv($s, 60), $s % 60);
    }
    return $s . 's';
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
   * @return array analyzer features
   */
  public function getFeatureData()
  {
    $j = json_decode((string)$this->features, true);
    return is_array($j) ? $j : [];
  }
}
