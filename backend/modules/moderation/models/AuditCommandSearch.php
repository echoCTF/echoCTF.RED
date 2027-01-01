<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;
use app\components\AuditBundle;

/**
 * Filter and sort of the commands list of an audit session.
 * The commands are read from the bundle files, so the filtering is done on the array.
 */
class AuditCommandSearch extends Model
{
  const PAGE_SIZE = 500;

  public $uid;
  public $pid;
  public $ppid;
  public $pts;
  /** @var string the bundle of a pair, its commands are listed one bundle after the other */
  public $bundle;
  /** @var string '1' leaves the healthcheck rows out of the list, the default */
  public $hide_healthcheck = '1';
  /** @var string '1' leaves the rows of the scripts out of the list */
  public $hide_scripts;
  /** @var string '1' leaves out the commands that the ignore list of the target leaves out of the analysis, the default */
  public $hide_ignored = '1';
  /** @var string '1' leaves out the programs the analysis does not count, the default */
  public $hide_not_analyzed = '1';
  /** @var array the time in ns from which the analysis counts the programs of each bundle ('' for a session),
   *   features.exec.counted_from */
  public $countedFrom = [];
  /** @var array[] the entries of AuditTargetIgnore::forTarget(), for hide_ignored */
  public $ignoreEntries = [];
  /** @var int AuditTargetIgnore::startMs(), for hide_ignored */
  public $ignoreStartMs = 0;
  /** @var string '1' guesses the pipelines of a bundle without pipe data, otherwise they are plain commands */
  public $guess_pipelines;
  public $exe;
  public $cmd;

  public function rules()
  {
    return [
      [['uid', 'pid', 'ppid', 'pts', 'bundle', 'exe', 'cmd', 'hide_healthcheck', 'hide_scripts', 'hide_ignored', 'hide_not_analyzed', 'guess_pipelines'], 'safe'],
    ];
  }

  /**
   * @return bool true when any filter is set
   */
  public function hasFilter()
  {
    foreach (['uid', 'pid', 'ppid', 'pts', 'bundle', 'exe', 'cmd'] as $a) {
      if ($this->$a !== null && trim((string)$this->$a) !== '') {
        return true;
      }
    }
    return $this->hide_healthcheck === '1' || $this->hide_scripts === '1' || $this->hide_ignored === '1' || $this->guess_pipelines === '1';
  }

  private function matches($r, $exact, $like)
  {
    foreach ($exact as $a) {
      $v = trim((string)$this->$a);
      if ($v !== '' && (string)($r[$a] ?? '') !== $v) {
        return false;
      }
    }
    $v = trim((string)$this->pts);
    if ($v !== '' && !in_array($v, explode(',', (string)$r['pts']), true)) {
      return false;
    }
    foreach ($like as $a) {
      $v = trim((string)$this->$a);
      if ($v !== '' && mb_stripos((string)$r[$a], $v) === false) {
        return false;
      }
    }
    return true;
  }

  /**
   * @param array $rows rows of AuditBundle::execList(), each with the key n set to its position.
   *   The rows of one healthcheck run are returned as one row with the key members, the stages of the
   *   flag pipeline as one member. The row shows the uid, pid, ppid, pts and exe of the healthcheck.sh.
   *   The rows of one run of a script are returned as one row in the same way, it shows its first command.
   * @param array $params request parameters
   * @return ArrayDataProvider
   */
  public function search($rows, $params)
  {
    $this->load($params);
    $exact = ['uid', 'pid', 'ppid', 'bundle'];
    $like = ['exe', 'cmd'];
    if ($this->hide_healthcheck === '1') {
      $rows = array_values(array_filter($rows, function ($r) {
        return $r['group'] !== 'HEALTHCHECK';
      }));
    }
    if ($this->hide_ignored === '1') {
      $ignored = AuditTargetIgnore::ignoredRows($rows, $this->ignoreEntries, $this->ignoreStartMs);
      $rows = array_values(array_filter($rows, function ($r) use ($ignored) {
        return !isset($ignored[$r['n']]);
      }));
    }
    // after the ignore list, which follows a process tree from its first program
    if ($this->hide_not_analyzed === '1') {
      $from = $this->countedFrom;
      $rows = array_values(array_filter($rows, function ($r) use ($from) {
        $t = $from[$r['bundle'] ?? ''] ?? null;
        return $t === null || $r['t'] >= $t / 1e9;
      }));
    }
    if ($this->hide_scripts === '1') {
      $rows = array_values(array_filter($rows, function ($r) {
        return $r['group'] !== 'SCRIPT';
      }));
    }
    if ($this->guess_pipelines !== '1') {
      // the guessed pipelines are plain commands
      $rows = array_map(function ($r) {
        if ($r['chain'] !== null && !$r['exact']) {
          $r['chain'] = null;
        }
        return $r;
      }, $rows);
    }
    $all = $rows;
    $matching = [];
    foreach ($all as $r) {
      if ($this->matches($r, $exact, $like)) {
        $matching[$r['n']] = true;
      }
    }
    // the stages of a pipeline stay together, the pipeline is listed when one of them matches
    $pipes = [];
    $chains = [];
    foreach ($all as $r) {
      if ($r['pipe'] !== null && isset($matching[$r['n']])) {
        $pipes[$r['pipe']] = true;
      }
      if ($r['chain'] !== null && isset($matching[$r['n']])) {
        $chains[$r['chain']] = true;
      }
    }
    $rows = array_values(array_filter($all, function ($r) use ($matching, $pipes, $chains) {
      return isset($matching[$r['n']])
        || ($r['pipe'] !== null && isset($pipes[$r['pipe']]))
        || ($r['chain'] !== null && isset($chains[$r['chain']]));
    }));

    // the execs of one healthcheck run or one run of a script that match the filters become one row that expands to them
    $runs = [];
    $plain = [];
    foreach ($rows as $r) {
      if ($r['group'] === '') {
        $plain[] = $r;
      } else {
        $runs[$r['run']][] = $r;
      }
    }
    foreach ($runs as $members) {
      $items = [];
      $pipes = [];
      foreach ($members as $m) {
        if ($m['pipe'] === null) {
          $items[] = $m;
        } else {
          $pipes[$m['pipe']][] = $m;
        }
      }
      foreach ($pipes as $stages) {
        // one command: the stages in the order of the pipeline
        usort($stages, function ($a, $b) {
          return array_search($a['cmd'], AuditBundle::HEALTHCHECK_PIPELINE) <=> array_search($b['cmd'], AuditBundle::HEALTHCHECK_PIPELINE);
        });
        $line = $stages[0];
        $line['cmd'] = implode(' | ', array_column($stages, 'cmd'));
        $line['pid'] = implode(',', array_column($stages, 'pid'));
        $line['n'] = min(array_column($stages, 'n'));
        $line['offset'] = min(array_column($stages, 'offset'));
        $items[] = $line;
      }
      usort($items, function ($a, $b) {
        return $a['n'] <=> $b['n'];
      });
      // the row shows the healthcheck.sh when it is among the matches, its position is the first command
      $row = $items[0];
      foreach ($items as $m) {
        if ($m['root']) {
          $row = $m;
          break;
        }
      }
      $row['n'] = $items[0]['n'];
      $row['offset'] = $items[0]['offset'];
      $row['gap'] = $items[0]['gap'];
      $row['cmd'] = ($row['group'] === 'SCRIPT' ? 'SCRIPT ' . $row['script'] : 'HEALTHCHECK') . ' (' . count($items) . ' command' . (count($items) === 1 ? '' : 's') . ')';
      $row['members'] = $items;
      $plain[] = $row;
    }

    // the stages of one pipeline become one row that expands to them
    $stages = [];
    $rows = [];
    foreach ($plain as $r) {
      if ($r['chain'] === null) {
        $rows[] = $r;
      } else {
        $stages[$r['chain']][] = $r;
      }
    }
    foreach ($stages as $members) {
      usort($members, function ($a, $b) {
        return $a['stage'] <=> $b['stage'];
      });
      $count = count($members);
      $row = $members[0];
      $row['group'] = $row['exact'] ? 'PIPELINE' : 'PIPELINE?';
      $row['cmd'] = ($row['exact'] ? 'PIPELINE (' : 'PIPELINE? (5 ms rule, ') . $count . ' command' . ($count === 1 ? '' : 's') . '): '
        . implode(' | ', array_column($members, 'cmd'));
      $row['exe'] = implode(' | ', array_column($members, 'exe'));
      $row['pid'] = implode(',', array_column($members, 'pid'));
      $first = $members[array_search(min(array_column($members, 'n')), array_column($members, 'n'))];
      $row['n'] = $first['n'];
      $row['offset'] = $first['offset'];
      $row['gap'] = $first['gap'];
      $row['members'] = $members;
      $rows[] = $row;
    }

    return new ArrayDataProvider([
      'allModels' => $rows,
      'key' => 'n',
      'pagination' => ['pageSize' => self::PAGE_SIZE],
      'sort' => [
        'defaultOrder' => ['n' => SORT_ASC],
        'attributes' => ['n', 'offset', 'gap', 'uid', 'pid', 'ppid', 'pts', 'exe', 'cmd'],
      ],
    ]);
  }
}
