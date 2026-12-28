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
   * @return array[] what the percentage of an evidence line counts, see evidenceOf()
   */
  public function getEvidenceOf()
  {
    return self::evidenceOf($this->evidenceList, $this->featureData);
  }

  /**
   * What the percentage of each evidence line counts. The analyzer records it in features.evidence_of; for what
   * was analyzed before it did, it is worked out from the ratios and totals that the features already have.
   * A line whose numbers cannot be worked out is left out.
   * @param string[] $lines the evidence lines
   * @return array[] line number => ['part' => int, 'total' => int, 'unit' => string]
   */
  public static function evidenceOf(array $lines, array $features)
  {
    if (isset($features['evidence_of']) && is_array($features['evidence_of'])) {
      return array_filter($features['evidence_of'], 'is_array');
    }
    $tty = (array)($features['tty'] ?? []);
    $out = [];
    foreach ($lines as $i => $line) {
      $line = (string)$line;
      if (!preg_match('/(\d+(?:\.(\d+))?)%/', $line, $m)) {
        continue;
      }
      $unit = 'input bytes';
      if (strpos($line, 'polished commands') !== false) {
        $unit = 'executed commands';
        $ratio = $features['exec']['polish_ratio'] ?? null;
        $total = $features['exec']['n_exec'] ?? null;
      } elseif (strpos($line, 'backspaces') !== false) {
        $ratio = $tty['backspace_ratio'] ?? null;
        $total = self::modeInput($tty, 'char');
      } elseif (strpos($line, 'in paste markers') !== false) {
        $mode = strpos($line, 'line-mode') !== false ? 'line' : 'char';
        $ratio = $tty[$mode === 'line' ? 'line_marker_paste_ratio' : 'marker_paste_ratio'] ?? null;
        $total = $ratio === null ? null : self::markerInput($tty, $mode, $ratio);
      } elseif (strpos($line, 'of the char-mode input') !== false) {
        $ratio = $tty['char_paste_ratio'] ?? null;
        $total = self::modeInput($tty, 'char');
      } elseif (strpos($line, 'line-mode terminal') !== false) {
        $ratio = $tty['line_paste_ratio'] ?? null;
        $total = self::modeInput($tty, 'line');
      } elseif (strpos($line, '% of chars') !== false) {
        // the oldest lines, over all the input
        $ratio = $tty['paste_ratio'] ?? null;
        $total = $tty['in_chars'] ?? null;
      } else {
        continue;
      }
      // shown only when they give a whole number and the percentage of the line
      if ($ratio === null || !$total || !self::isWhole($ratio * $total)
        || abs(100 * $ratio - (float)$m[1]) > 0.5 * pow(10, -strlen($m[2] ?? '')) + 1e-9) {
        continue;
      }
      $out[$i] = ['part' => (int)round($ratio * $total), 'total' => (int)$total, 'unit' => $unit];
    }
    return $out;
  }

  private static function isWhole($n)
  {
    return abs($n - round($n)) < 1e-6;
  }

  /**
   * @return int|null the input bytes on the ptys of one input mode (features.tty), null when it cannot be worked out
   */
  private static function modeInput(array $tty, $mode)
  {
    if (!isset($tty['in_chars'])) {
      return null;
    }
    // analyzed before the input modes: the ratios are over all the input
    $modes = array_values(array_unique($tty['input_modes'] ?? [$mode]));
    if ($modes === [$mode]) {
      return (int)$tty['in_chars'];
    }
    $char = $tty['char_paste_ratio'] ?? null;
    $line = $tty['line_paste_ratio'] ?? null;
    if ($char === null || $line === null || abs($char - $line) < 1e-9) {
      return null;
    }
    // both modes: paste_ratio * all = char * charInput + line * (all - charInput)
    $charInput = $tty['in_chars'] * ($tty['paste_ratio'] - $line) / ($char - $line);
    if (!self::isWhole($charInput)) {
      return null;
    }
    return $mode === 'char' ? (int)round($charInput) : (int)$tty['in_chars'] - (int)round($charInput);
  }

  /**
   * The input bytes a paste marker ratio is over: the input of the mode without the markers, 6 bytes each.
   * Only when all the ptys have that mode. From the lengths of the pastes when features lists all of them,
   * else from the number of pastes, and then only when one number of markers fits.
   * @return int|null
   */
  private static function markerInput(array $tty, $mode, $ratio)
  {
    if (!isset($tty['in_chars'], $tty['marker_paste_events']) || !$ratio || array_values(array_unique($tty['input_modes'] ?? [])) !== [$mode]) {
      return null;
    }
    $all = (int)$tty['in_chars'];
    $events = (int)$tty['marker_paste_events'];
    $pastes = $tty['marker_paste_list'] ?? [];
    if (count($pastes) === $events) {
      $total = array_sum(array_column($pastes, 'len')) / $ratio;
      // the markers must fit the number of pastes, else the list misses bytes of a paste with no end
      $markers = ($all - $total) / 6;
      if (self::isWhole($total) && self::isWhole($markers) && $markers <= 2 * $events && $markers >= 2 * $events - 2) {
        return (int)round($total);
      }
    }
    // a start and an end marker for each paste, one less or a few more when a paste has no end
    $fits = [];
    for ($m = max(0, 2 * $events - 2); $m <= 2 * $events + 6; $m++) {
      if ($all - 6 * $m > 0 && self::isWhole($ratio * ($all - 6 * $m))) {
        $fits[] = $all - 6 * $m;
      }
    }
    return count($fits) === 1 ? $fits[0] : null;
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
