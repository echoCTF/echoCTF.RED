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
  /** @var string '1' leaves the healthcheck rows out of the list */
  public $hide_healthcheck;
  public $comm;
  public $cmd;

  public function rules()
  {
    return [
      [['uid', 'pid', 'ppid', 'pts', 'comm', 'cmd', 'hide_healthcheck'], 'safe'],
    ];
  }

  /**
   * @return bool true when any filter is set
   */
  public function hasFilter()
  {
    foreach (['uid', 'pid', 'ppid', 'pts', 'comm', 'cmd'] as $a) {
      if ($this->$a !== null && trim((string)$this->$a) !== '') {
        return true;
      }
    }
    return $this->hide_healthcheck === '1';
  }

  private function matches($r, $exact, $like)
  {
    foreach ($exact as $a) {
      $v = trim((string)$this->$a);
      if ($v !== '' && (string)$r[$a] !== $v) {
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
   *   flag pipeline as one member. The row shows the uid, pid, ppid, pts and comm of the healthcheck.sh.
   * @param array $params request parameters
   * @return ArrayDataProvider
   */
  public function search($rows, $params)
  {
    $this->load($params);
    $exact = ['uid', 'pid', 'ppid'];
    $like = ['comm', 'cmd'];
    if ($this->hide_healthcheck === '1') {
      $rows = array_values(array_filter($rows, function ($r) {
        return $r['group'] === '';
      }));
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
    foreach ($all as $r) {
      if ($r['pipe'] !== null && isset($matching[$r['n']])) {
        $pipes[$r['pipe']] = true;
      }
    }
    $rows = array_values(array_filter($all, function ($r) use ($matching, $pipes) {
      return isset($matching[$r['n']]) || ($r['pipe'] !== null && isset($pipes[$r['pipe']]));
    }));

    // the execs of one healthcheck run that match the filters become one row that expands to them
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
      $row['cmd'] = 'HEALTHCHECK (' . count($items) . ' command' . (count($items) === 1 ? '' : 's') . ')';
      $row['members'] = $items;
      $plain[] = $row;
    }
    $rows = $plain;

    return new ArrayDataProvider([
      'allModels' => $rows,
      'key' => 'n',
      'pagination' => ['pageSize' => self::PAGE_SIZE],
      'sort' => [
        'defaultOrder' => ['n' => SORT_ASC],
        'attributes' => ['n', 'offset', 'gap', 'uid', 'pid', 'ppid', 'pts', 'comm', 'cmd'],
      ],
    ]);
  }
}
