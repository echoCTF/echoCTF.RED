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
    return self::evidenceDetailsOf($this->featureData);
  }

  /**
   * The condition of the records with a command in their story that holds a text.
   * @param string $column the story column
   */
  public static function commandContains($column, $text)
  {
    return new \yii\db\Expression('JSON_SEARCH(' . $column . ", 'one', :command, NULL, '$.commands[*].text') IS NOT NULL",
      [':command' => '%' . addcslashes($text, '\\%_') . '%']);
  }

  /**
   * The stored details of the evidence lines. A paste line shows the texts between paste markers when
   * there are any: an analysis that stored the pasted writes there instead ('list' is 'writes') is put back.
   * @return array[] see getEvidenceDetails()
   */
  public static function evidenceDetailsOf(array $features)
  {
    $d = $features['evidence_details'] ?? [];
    if (!is_array($d)) {
      return [];
    }
    $marked = $features['tty']['marker_paste_list'] ?? [];
    foreach ($d as $i => $detail) {
      if (!$marked || ($detail['kind'] ?? '') !== 'paste' || ($detail['list'] ?? '') !== 'writes') {
        continue;
      }
      $d[$i]['items'] = array_map(function ($w) use ($features) {
        $item = [
          't' => $w['t'], 'text' => $w['text'],
          'note' => $w['len'] . ' chars' . (isset($w['lines']) ? ', ' . $w['lines'] . ((int)$w['lines'] === 1 ? ' line' : ' lines') : ''),
          'uids' => $w['uids'] ?? [], 'uid_of' => $w['uid_of'] ?? 'input',
        ];
        // a merged pair: the session the text is from
        foreach ($features['sessions'] ?? [] as $s) {
          if ($s['first'] <= $w['t'] && $w['t'] <= $s['last']) {
            $item['src'] = $s['bundle'];
            break;
          }
        }
        return $item;
      }, $marked);
      $d[$i]['total'] = (int)($features['tty']['marker_paste_events'] ?? count($marked));
    }
    return $d;
  }

  /**
   * @return array[] the items of an evidence line with identical texts as one row, in the order first seen:
   * ['t' => ns, 'text', 'note', 'src' => string[], 'uids' => int[], 'uid_of', 'n' => how many times].
   * Notes must be the same too, except the gaps of the pacing lines, which become a range.
   */
  public static function groupItems(array $items)
  {
    $rows = [];
    foreach ($items as $it) {
      $note = (string)($it['note'] ?? '');
      $gap = preg_match('/^gap (\d+(?:\.\d+)?)s$/', $note, $g) ? (float)$g[1] : null;
      $key = json_encode([$it['text'] ?? '', $it['uid_of'] ?? 'exec', $gap === null ? $note : '']);
      if (!isset($rows[$key])) {
        $rows[$key] = [
          't' => $it['t'] ?? 0, 'text' => (string)($it['text'] ?? ''), 'note' => $note, 'src' => [], 'uids' => [],
          'uid_of' => $it['uid_of'] ?? 'exec', 'n' => 0, 'gaps' => [],
        ];
      }
      $rows[$key]['n'] += (int)($it['n'] ?? 1);
      if ($gap !== null) {
        $rows[$key]['gaps'][] = $gap;
      }
      if (!empty($it['src'])) {
        $rows[$key]['src'][substr($it['src'], 0, 8)] = true;
      }
      foreach ((array)($it['uids'] ?? []) as $uid) {
        $rows[$key]['uids'][$uid] = true;
      }
    }
    foreach ($rows as &$row) {
      if ($row['gaps']) {
        $min = min($row['gaps']);
        $max = max($row['gaps']);
        $row['note'] = 'gap ' . $min . ($max > $min ? '-' . $max : '') . 's';
      }
      $row['src'] = array_map('strval', array_keys($row['src']));
      $row['uids'] = array_keys($row['uids']);
      unset($row['gaps']);
    }
    unset($row);
    return array_values($rows);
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

  /**
   * @param array $story of a session or a pair
   * @param array $features of the same
   * @return string[][] all the input types of each command of the story, by its index
   */
  public static function inputsOf(array $story, array $features)
  {
    $pipelines = [];
    foreach ($features['pipeline']['items'] ?? [] as $i) {
      $pipelines[(string)($i['where'] ?? '')][self::lineKey($i['text'] ?? '')] = true;
    }
    $out = [];
    foreach ($story['commands'] ?? [] as $n => $c) {
      $input = (string)($c['input'] ?? '');
      $types = [$input];
      $line = self::lineKey($c['text'] ?? '');
      // input holds one type, a command on a terminal is also pasted or typed
      if (($c['chan'] ?? '') === 'tty' && ($input === 'pipeline' || $input === 'shell handler')) {
        if (isset($c['pasted'])) {
          $types[] = $c['pasted'] ? 'pasted' : 'typed';
        } elseif ($input === 'pipeline') {
          // older stories do not say it, the features do
          $types[] = isset($pipelines['paste'][$line]) || !isset($pipelines['tty'][$line]) ? 'pasted' : 'typed';
        }
      }
      if ($input === 'shell handler' && array_filter($pipelines, function ($lines) use ($line) {
        return isset($lines[$line]);
      })) {
        $types[] = 'pipeline';
      }
      sort($types);
      $out[$n] = $types;
    }
    return $out;
  }

  /**
   * @param array $actions of a summary
   * @param array $story of the same session or pair
   * @param array $features of the same
   * @return string[][] all the input types of each line of the summary, by its index
   */
  public static function lineInputsOf(array $actions, array $story, array $features)
  {
    $inputs = self::inputsOf($story, $features);
    $commands = [];
    foreach ($story['commands'] ?? [] as $i => $c) {
      $commands[($c['src'] ?? '') . "\n" . ($c['chan'] ?? '') . "\n" . ($c['text'] ?? '')][$i] = (float)($c['t'] ?? 0);
    }
    // the story counts from the player start, the summary from the first record
    $offset = (($story['base_ns'] ?? 0) - ($story['t0_ns'] ?? 0)) / 1e9;
    $out = [];
    foreach ($actions as $n => $a) {
      if (($a['type'] ?? '') !== 'line') {
        continue;
      }
      $types = [];
      $best = null;
      // the same line can be there more than once, the nearest in time is this one
      foreach ($commands[($a['src'] ?? '') . "\n" . ($a['chan'] ?? '') . "\n" . ($a['text'] ?? '')] ?? [] as $i => $t) {
        $distance = abs($t + $offset - (float)($a['t'] ?? 0));
        if ($best === null || $distance < $best) {
          $best = $distance;
          $types = $inputs[$i];
        }
      }
      if (!empty($a['handler'])) {
        $types[] = 'shell handler';
      }
      if (!empty($a['pipeline'])) {
        $types[] = 'pipeline';
      }
      $types = array_unique($types);
      sort($types);
      $out[$n] = $types;
    }
    return $out;
  }

  private static function lineKey($text)
  {
    return str_replace("\t", '', (string)$text);
  }

  /**
   * @param array $story of a session or a pair
   * @param array $features of the same
   * @return int[]|null [pasted, all] of the lines entered on a terminal, null when the story marks none as pasted
   */
  public static function commandsPasted(array $story, array $features)
  {
    $pasted = $all = 0;
    $inputs = self::inputsOf($story, $features);
    foreach ($story['commands'] ?? [] as $i => $c) {
      if (($c['chan'] ?? '') !== 'tty') {
        continue;
      }
      // a run of the same line lists two, the second has the length of the run
      $n = isset($c['repeats']) ? (int)$c['repeats'] - 1 : 1;
      $all += $n;
      // 'pasted' says it for every command, older stories only have the input
      if ($c['pasted'] ?? in_array('pasted', $inputs[$i], true)) {
        $pasted += $n;
      }
    }
    return $pasted ? [$pasted, $all] : null;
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
