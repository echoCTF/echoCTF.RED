<?php

namespace app\modules\moderation\models;

use Yii;
use yii\helpers\Html;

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
 * @property int|null $llm_provider_id the provider `backend audit/judge` asks about the session, null when it is not queued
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
   * @return \yii\db\Query the ids of the players whose account is suspended or deleted, their sessions are not looked at
   */
  private static function suspendedPlayers()
  {
    return (new \yii\db\Query())->select('id')->from('player')
      ->where(['status' => [\app\modules\frontend\models\Player::STATUS_SUSPENDED, \app\modules\frontend\models\Player::STATUS_DELETED]]);
  }

  /**
   * Leave out of a query the players whose account is suspended or deleted, a row without a player is kept.
   * @param \yii\db\Query $query
   * @param string $column the player of a row
   * @param string|null $story the story of a session: it still has the player when the account is removed from the
   *   database, which sets the player of its sessions to null
   */
  public static function leaveOutSuspended($query, $column = 'player_id', $story = null)
  {
    $none = [$column => null];
    if ($story !== null) {
      $none = ['and', $none, new \yii\db\Expression("JSON_VALUE($story, '$.player_id') IS NULL")];
    }
    // NULL NOT IN () is true when no player is suspended
    return $query->andWhere(['or', $none, ['and', ['not', [$column => null]], ['not in', $column, self::suspendedPlayers()]]]);
  }

  /**
   * @return bool true when the account of the player is suspended or deleted
   */
  public static function isSuspended($playerId)
  {
    return $playerId !== null && self::suspendedPlayers()->andWhere(['id' => $playerId])->exists(static::getDb());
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
        return self::writeItem($w, $features);
      }, $marked);
      $d[$i]['total'] = (int)($features['tty']['marker_paste_events'] ?? count($marked));
    }
    return $d;
  }

  /**
   * @return array[] the items of an evidence line with identical texts as one row, in the order first seen:
   * ['t' => ns, 'text', 'note', 'src' => string[], 'uids' => int[], 'uid_of', 'n' => how many times,
   * 'places' => array[] of ['bundle' => string|null, 'src' => string, 'pid' => int|null, 'offset' => float|null], one per item].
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
          'uid_of' => $it['uid_of'] ?? 'exec', 'n' => 0, 'gaps' => [], 'places' => [],
        ];
      }
      $rows[$key]['n'] += (int)($it['n'] ?? 1);
      if ($gap !== null) {
        $rows[$key]['gaps'][] = $gap;
      }
      $rows[$key]['places'][] = ['bundle' => $it['src'] ?? null, 'src' => substr((string)($it['src'] ?? ''), 0, 8), 'pid' => $it['pid'] ?? null, 'offset' => $it['offset'] ?? null];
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

  /**
   * @param array $features of a session or a pair
   * @param int $t the time of a line in ns, exact to a millisecond
   * @return string|null the name of the shell handler that sent the line, null when it is not known
   */
  public static function handlerOf(array $features, $t)
  {
    foreach ($features['handler']['named'] ?? [] as $line) {
      if (abs($line['t'] - $t) <= 1000000) {
        return $line['name'];
      }
    }
    return null;
  }

  /**
   * @param string $types the input types of a line as shown
   * @param string|null $handler the name of the shell handler that sent it
   * @return string the types as HTML, the shell handler with its name on hover
   */
  public static function inputHtml($types, $handler)
  {
    $html = Html::encode($types);
    return $handler === null ? $html : str_replace('shell handler', Html::tag('abbr', 'shell handler', ['title' => $handler]), $html);
  }

  private static function lineKey($text)
  {
    return str_replace("\t", '', (string)$text);
  }

  /**
   * The item of the evidence for a stored pasted write.
   * @param array $w an entry of paste_list or marker_paste_list of the features
   */
  private static function writeItem(array $w, array $features)
  {
    $item = [
      't' => $w['t'], 'text' => $w['text'],
      'note' => $w['len'] . ' chars' . (isset($w['lines']) ? ', ' . $w['lines'] . ((int)$w['lines'] === 1 ? ' line' : ' lines') : ''),
      'uids' => $w['uids'] ?? [], 'uid_of' => $w['uid_of'] ?? 'input',
    ];
    return self::withSource($item, $features);
  }

  /** A merged pair: the session the item is from. */
  private static function withSource(array $item, array $features)
  {
    foreach ($features['sessions'] ?? [] as $s) {
      if ($s['first'] <= $item['t'] && $item['t'] <= $s['last']) {
        $item['src'] = $s['bundle'];
        break;
      }
    }
    return $item;
  }

  /** The name of each kind of evidence, the same on its lines, in the evidence types and in the title of its help. */
  const EVIDENCE_NAMES = [
    'pacing_cmds' => 'command pacing',
    'pacing_exec' => 'exec pacing',
    'think' => 'reading time',
    'cursor' => 'cursor position requests',
    'pipeline' => 'long pipeline',
    'chat' => 'chatbot-like commands',
    'odd_chars' => 'characters from no keyboard',
    'web_timing' => 'steady web requests',
    'handler' => 'shell handler automation',
    'polish' => 'polished executed commands',
    'polish_typed' => 'polished typed commands',
    'sig_strong' => 'agent names in the output',
    'sig_soft' => 'agent artifacts in the output',
    'churn' => 'screen redraws',
    'typo' => 'typing mistakes',
    'keys' => 'interactive shell keys',
    'blind' => 'blind session',
    'gaps' => 'recording gaps',
  ];

  /**
   * An evidence line as it is shown: the name of its kind, then what changes with the session in parentheses.
   * A line in another wording is left as it is.
   */
  private static function evidenceLine($kind, $line)
  {
    if (!preg_match('/^(.*?)( [+-]\d+)?$/s', (string)$line, $m)) {
      return $line;
    }
    $text = $m[1];
    $points = $m[2] ?? '';
    $lines = function ($n, $what) {
      return $n . ' ' . $what . ((int)$n === 1 ? '' : 's');
    };
    $rules = [
      'pacing_cmds' => ['/^(uniform|fast|quick) (.*?) ?command(?: (\(tty \+ non-tty\)))? pacing \((.*)\)$/', function ($m) {
        $what = trim($m[2] . ' ' . trim($m[3], '()'));
        return 'command pacing (' . $m[1] . ($what !== '' ? ', ' . $what : '') . ', ' . $m[4] . ')';
      }],
      'pacing_exec' => ['/^(uniform|fast|quick) exec pacing \((.*)\)$/', function ($m) {
        return 'exec pacing (' . $m[1] . ', ' . $m[2] . ')';
      }],
      'think' => ['/^(?:(no) reading time|(reads longer after more output)) \((.*)\)$/', function ($m) {
        return 'reading time (' . ($m[1] !== '' ? 'none' : 'longer after more output') . ', ' . $m[3] . ')';
      }],
      'cursor' => ['/^(?:a terminal emulator answered the cursor position requests \((.*)\)|no answer to (\d+) cursor position requests: no terminal emulator)$/', function ($m) {
        return 'cursor position requests (' . (($m[2] ?? '') !== '' ? 'no answer to ' . $m[2] . ', no terminal emulator' : 'answered by a terminal emulator, ' . $m[1]) . ')';
      }],
      'polish' => ['/^(highly )?polished commands \((.*)\)$/', function ($m) {
        return 'polished executed commands (' . ($m[1] !== '' ? 'high, ' : '') . $m[2] . ')';
      }],
      'sig_strong' => ['/^agent artifacts in output \((.*)\)$/', function ($m) {
        return 'agent names in the output (' . $m[1] . ')';
      }],
      'sig_soft' => ['/^agent artifacts in output \((.*)\)$/', function ($m) {
        return 'agent artifacts in the output (' . $m[1] . ')';
      }],
      'churn' => ['/^agent-TUI redraw churn \((.*)\)$/', function ($m) {
        return 'screen redraws (agent-TUI redraw churn, ' . $m[1] . ')';
      }],
      'typo' => ['/^human typo rate \((.*)\)$/', function ($m) {
        return 'typing mistakes (' . $m[1] . ')';
      }],
      'pipeline' => ['/^long pipeline in (\d+) command line\(s\) \((.*)\)$/', function ($m) use ($lines) {
        return 'long pipeline (in ' . $lines($m[1], 'command line') . ', ' . $m[2] . ')';
      }],
      'odd_chars' => ['/^(U\+FFFC or private use characters .*)$/s', function ($m) {
        return 'characters from no keyboard (' . $m[1] . ')';
      }],
      'blind' => ['/^blind session: (.*)$/s', function ($m) {
        return 'blind session (' . $m[1] . ')';
      }],
      'gaps' => ['/^recording gaps: (.*)$/s', function ($m) {
        return 'recording gaps (' . $m[1] . ')';
      }],
    ];
    if (!isset($rules[$kind]) || !preg_match($rules[$kind][0], $text, $mm)) {
      return $line;
    }
    return $rules[$kind][1]($mm) . $points;
  }

  /**
   * The evidence as it is shown, with the paste line split in two: what was pasted between paste
   * markers, and what was judged a paste by the timing of its write alone. The points stay on one of them.
   * Every line starts with the name of its kind, see EVIDENCE_NAMES.
   * @param array $lines the evidence lines, as getEvidenceList()
   * @param array $features of a session or a pair
   * @param array $story of the same
   * @return array ['lines' => string[], 'kinds' => string[], 'of' => array, 'details' => array, 'names' => array, in the
   *   same order, 'types' => string[] the kinds of evidence by name, each once]
   */
  public static function pasteSplit(array $lines, array $features, array $story)
  {
    $kinds = $features['evidence_kinds'] ?? [];
    $details = self::evidenceDetailsOf($features);
    $of = self::evidenceOf($lines, $features);
    $out = ['lines' => [], 'kinds' => [], 'of' => [], 'details' => [], 'names' => [], 'types' => []];
    $add = function ($line, $kind, $of, $detail, $type) use (&$out) {
      $out['lines'][] = $line;
      $out['kinds'][] = $kind;
      $out['of'][] = $of;
      $out['details'][] = $detail;
      $out['names'][] = $type;
      if ($type !== null && !in_array($type, $out['types'], true)) {
        $out['types'][] = $type;
      }
    };
    foreach (array_values($lines) as $i => $line) {
      $kind = $kinds[$i] ?? '';
      if (strpos((string)$line, 'pacing not judged') === 0) {
        // older analyses have a line for what was not judged
        continue;
      }
      if ($kind === 'paste') {
        foreach (self::pasteLines((string)$line, $details[$i] ?? null, $features, $story) as $p) {
          $add($p[0], 'paste', null, $p[1], $p[2]);
        }
      } else {
        $type = $kind === '' ? null : (self::EVIDENCE_NAMES[$kind] ?? str_replace('_', ' ', $kind));
        $add(self::evidenceLine($kind, $line), $kind, $of[$i] ?? null, $details[$i] ?? null, $type);
      }
    }
    return $out;
  }

  /**
   * The writes judged a paste by their timing in a session that also has paste markers. An analysis
   * without paste_times has the first ones only, and does not say on which kind of terminal they were.
   * @param array[] $marked marker_paste_list
   * @return array[] in time order, ['t' => ns] and, when the write was stored, the rest of an item
   */
  private static function timedPastes(array $features, array $marked)
  {
    $tty = $features['tty'] ?? [];
    $stored = array_column($tty['paste_list'] ?? [], null, 't');
    if (isset($tty['paste_times'])) {
      $times = $tty['paste_times'];
    } else {
      $times = in_array('line', (array)($tty['input_modes'] ?? []), true) ? [] : array_keys($stored);
    }
    $isMarked = array_column($marked, 't', 't');
    $places = $tty['paste_places'] ?? [];
    sort($times);
    $items = [];
    foreach ($times as $t) {
      if (!isset($isMarked[$t])) {
        $items[] = (isset($stored[$t]) ? self::writeItem($stored[$t], $features) : ['t' => $t])
          + ['pid' => $places[$t][0] ?? null, 'offset' => $places[$t][1] ?? null, 'line' => $places[$t][2] ?? null, 'more' => $places[$t][3] ?? []];
      }
    }
    return $items;
  }

  /**
   * The lines that take the place of a paste line, see pasteSplit().
   * @return array[] of [string line, array|null detail, string type]
   */
  private static function pasteLines($line, $detail, array $features, array $story)
  {
    // long lines of a line-mode terminal are not counted as pasted, typed ones look the same there
    $long = strpos($line, 'long lines on a line-mode terminal') === 0;
    $points = preg_match('/([+-]\d+)\s*$/', $line, $m) ? $m[1] : '+0';
    $marked = $features['tty']['marker_paste_list'] ?? [];
    $items = is_array($detail) ? $detail['items'] ?? [] : [];
    $markItems = $marked ? $items : [];
    $timed = [];
    if (!$long) {
      $timed = $marked ? self::timedPastes($features, $marked) : $items;
    }
    usort($timed, function ($a, $b) {
      return $a['t'] <=> $b['t'];
    });
    $markTimes = array_column($markItems, 't');
    sort($markTimes);

    $count = ['marked' => 0, 'timed' => 0];
    $all = 0;
    $rows = [];
    $m = $p = 0;
    // a row for each write of $here, a write that was not stored shows the text of its line
    $addRows = function (array $here, $text) use (&$rows, $features) {
      foreach ($here as $item) {
        if (isset($item['text'])) {
          $rows[] = $item;
        } elseif ($text !== null) {
          $rows[] = self::withSource($item + ['text' => $text, 'note' => '1 line', 'uids' => [], 'uid_of' => 'input'], $features);
        }
      }
    };
    // the writes up to a time, not yet given to a line
    $take = function ($until) use (&$m, &$p, $markTimes, $timed) {
      $mark = false;
      while ($m < count($markTimes) && $markTimes[$m] <= $until) {
        $mark = true;
        $m++;
      }
      $here = [];
      while ($p < count($timed) && $timed[$p]['t'] <= $until) {
        $here[] = $timed[$p++];
      }
      return [$mark, $here];
    };
    $base = (int)($story['base_ns'] ?? 0);
    $inputs = self::inputsOf($story, $features);
    $last = null;
    $mark = false;
    $here = [];
    foreach ($story['commands'] ?? [] as $i => $c) {
      // the story rounds to a millisecond
      $t = $base + (int)round((float)($c['t'] ?? 0) * 1e9) + 1000000;
      if (($c['chan'] ?? '') === 'restart') {
        // a write of the session before the restart is not of a line after it
        $addRows($take($t)[1], null);
      }
      if (($c['chan'] ?? '') !== 'tty' || !empty($c['editor'])) {
        continue;
      }
      // the lines of one write have the same time
      $new = $t !== $last;
      if ($new) {
        list($mark, $here) = $take($t);
        $last = $t;
      }
      // the first of a run of one line and then the run, which has its length
      $n = isset($c['repeats']) ? $c['repeats'] - 1 : 1;
      $all += $n;
      $type = null;
      if ($c['pasted'] ?? ($mark || in_array('pasted', $inputs[$i], true))) {
        $type = 'marked';
      } elseif ($here && ($c['input'] ?? '') !== 'shell handler') {
        $type = 'timed';
      }
      if ($type !== null) {
        $count[$type] += $n;
      }
      if ($new && $type !== 'marked') {
        $addRows($here, $c['text'] ?? '');
      }
      // the writes of the repeats that are not listed are not of the next line
      if (isset($c['repeats_until'])) {
        $hidden = $take($base + (int)round((float)$c['repeats_until'] * 1e9) + 1000000)[1];
        if ($type !== 'marked') {
          $addRows($hidden, $c['text'] ?? '');
        }
      }
    }
    $addRows(array_slice($timed, $p), null);

    // without paste markers every pasted write is a timed one, as stored
    $timedDetail = $detail;
    if ($marked) {
      $timedDetail = $rows ? ['kind' => 'paste', 'total' => count($rows), 'items' => $rows] : null;
    }
    $markDetail = $markItems ? $detail : null;
    $of = function ($type) use (&$count, &$all) {
      return $all ? ' (' . $count[$type] . ' of ' . $all . ' lines)' : '';
    };
    $hasMarked = $count['marked'] > 0 || $markItems;
    $hasTimed = $count['timed'] > 0 || ($marked ? $rows : $items);

    $out = [];
    if ($long) {
      if ($hasMarked) {
        $out[] = ['pasted with markers' . $of('marked') . ' +0', $markDetail, 'pasted with markers'];
      }
      $out[] = [preg_replace('/^long lines on a line-mode terminal \((.*)\)/', 'pasted by timing (long lines on a line-mode terminal, $1)', $line, 1), $marked ? null : $detail, 'pasted by timing'];
      return $out;
    }
    // the points go to the markers when the analyzer scored the share between them, or nothing else was pasted
    $onMarkers = strpos($line, 'in paste markers') !== false || ($hasMarked && !$hasTimed);
    if ($hasMarked || $onMarkers) {
      $out[] = ['pasted with markers' . $of('marked') . ' ' . ($onMarkers ? $points : '+0'), $markDetail, 'pasted with markers'];
    }
    if ($hasTimed || !$onMarkers) {
      $out[] = ['pasted by timing' . $of('timed') . ' ' . ($onMarkers ? '+0' : $points), $timedDetail, 'pasted by timing'];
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
