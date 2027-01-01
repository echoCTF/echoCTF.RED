<?php

namespace app\components;

use app\modules\moderation\models\AuditSession;

/**
 * Which rows of the Commands, Session story, Session summary and Timeline tabs are behind the
 * evidence of a session or a pair. A row gets the names of its evidence, for its color and title.
 * A session analyzed before the places of the evidence were saved has none.
 */
class AuditEvidenceRows
{
  const NS = 1000000000;

  /** @var array[] the items of the evidence, each with the name and the kind of its evidence */
  private $items = [];
  /** @var array[] the items of a program by its pid, a script has thousands of rows */
  private $byPid;
  private $firstExec;
  private $firstRecord;

  /**
   * @param AuditSession|\app\modules\moderation\models\AuditPair $model
   */
  public function __construct($model)
  {
    $features = $model->featureData;
    $this->firstExec = (array)($features['first_exec'] ?? []);
    $this->firstRecord = (array)($features['first_record'] ?? []);
    if (!$this->firstRecord) {
      return;
    }
    $evidence = AuditSession::pasteSplit($model->evidenceList, $features, $model->storyData);
    foreach ($evidence['details'] as $i => $d) {
      foreach (is_array($d) ? $d['items'] ?? [] : [] as $it) {
        // a session has one bundle, its items do not say it
        $it += ['name' => $evidence['names'][$i], 'kind' => $evidence['kinds'][$i],
          'src' => (string)array_keys($this->firstRecord)[0], 'pid' => null, 'offset' => null, 'line' => null, 'more' => []];
        $this->items[] = $it;
        // the other lines of a paste
        foreach ($it['more'] as list($pid, $offset, $line)) {
          $this->items[] = ['pid' => $pid, 'offset' => $offset, 'line' => $line] + $it;
        }
      }
    }
  }

  /**
   * The options of a row: the color of the evidence and its names on hover, none for a row that is not evidence.
   * @param string[] $names
   */
  public static function options(array $names)
  {
    $names = array_unique(array_filter($names));
    return $names ? ['class' => 'table-warning', 'title' => 'Evidence: ' . implode(', ', $names)] : [];
  }

  private function names(callable $match)
  {
    return array_column(array_filter($this->items, $match), 'name');
  }

  /**
   * @param array $c a row of AuditCommandSearch, also one that expands to its members
   */
  public function command(array $c)
  {
    if ($this->byPid === null) {
      $this->byPid = [];
      foreach ($this->items as $it) {
        if ($it['pid'] !== null) {
          $this->byPid[(string)$it['pid']][] = $it;
        }
      }
    }
    $names = [];
    foreach ($c['members'] ?? [$c] as $m) {
      foreach ($this->byPid[(string)$m['pid']] ?? [] as $it) {
        if (abs($it['offset'] - $m['offset']) < 0.0005 && (!isset($m['bundle']) || $m['bundle'] === $it['src'])) {
          $names[] = $it['name'];
        }
      }
    }
    return $names;
  }

  /**
   * @param array $c a command of the story
   * @param int $start the ns the times of the story count from
   */
  public function storyCommand(array $c, $start)
  {
    $t = $start + (int)round((float)($c['t'] ?? 0) * self::NS);
    $until = $start + (int)round((float)($c['repeats_until'] ?? 0) * self::NS);
    return $this->line($t, max($t, $until), $c['text'] ?? '');
  }

  /**
   * A line of the story or the summary.
   * @param int $t its time in ns
   * @param int $until the time of its last repeat
   */
  private function line($t, $until, $text)
  {
    $row = preg_replace('/\s+/', '', (string)$text);
    return $this->names(function ($it) use ($t, $until, $row) {
      // the story and the summary round to a millisecond
      if ($it['line'] === null || $it['line'] < $t - 1000000 || $it['line'] > $until + 1000000) {
        return false;
      }
      // the lines of one write have the same time, all of them are of a paste
      $text = preg_replace('/\s+/', '', (string)$it['text']);
      return $it['kind'] === 'paste' || ($row !== '' && ($it['kind'] === 'pipeline' ? strpos($text, $row) !== false : strncmp($text, $row, 200) === 0));
    });
  }

  /**
   * An action of the summary.
   * @param int $start the ns the times of the summary count from
   */
  public function action(array $a, $start)
  {
    $t = $start + (int)round((float)($a['t'] ?? 0) * self::NS);
    $until = max($t, $start + (int)round((float)($a['last_t'] ?? 0) * self::NS));
    $type = $a['type'] ?? '';
    if ($type === 'line') {
      return $this->line($t, $t, $a['text'] ?? '');
    }
    if ($type !== 'command' && $type !== 'web') {
      return [];
    }
    return $this->names(function ($it) use ($a, $t, $until, $type) {
      if ($it['line'] !== null || ($it['until'] ?? $it['t']) < $t - 1000000 || $it['t'] > $until + 1000000
        // a run of web requests goes on after a restart
        || ($it['kind'] !== 'web_timing' && isset($a['src']) && $a['src'] !== $it['src'])) {
        return false;
      }
      if ($type === 'command') {
        return $it['pid'] !== null && $it['text'] === ($a['text'] ?? '');
      }
      return $it['kind'] === 'web_timing' ? ($a['sender'] ?? '') === 'player' && $it['text'] === ($a['ua'] ?? '')
        : $it['kind'] === 'odd_chars' && $it['text'] === ($a['path'] ?? '');
    });
  }

  /**
   * @param array $e a row of AuditBundle::timelineList()
   * @return int|null the ns its time counts from, null when the analysis did not save it
   */
  public function eventStart(array $e)
  {
    return $this->firstRecord[$e['bundle'] ?? array_keys($this->firstRecord)[0] ?? ''] ?? null;
  }

  /**
   * @param array $e a row of AuditBundle::timelineList()
   */
  public function event(array $e)
  {
    return $this->names(function ($it) use ($e) {
      if (isset($e['bundle']) && $e['bundle'] !== $it['src'] || !isset($this->firstRecord[$it['src']])) {
        return false;
      }
      if ($e['kind'] === 'EXEC' && $it['pid'] === null) {
        return false;
      }
      $at = $e['kind'] === 'EXEC' ? $this->firstExec[$it['src']] + $it['offset'] * self::NS : $it['t'];
      // the timeline rounds to a microsecond
      return abs($at - $this->firstRecord[$it['src']] - $e['t'] * self::NS) < 2000
        && ($e['kind'] !== 'EXEC' || strpos($e['text'], ' pid=' . $it['pid'] . ' ') !== false);
    });
  }
}
