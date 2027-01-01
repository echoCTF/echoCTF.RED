<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;

/**
 * Filter and sort of the commands list of an audit session, the programs below the one that started them.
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
  /** @var string '1' leaves the programs of the healthcheck out of the list, the default */
  public $hide_healthcheck = '1';
  /** @var string '1' leaves the programs of the scripts out of the list */
  public $hide_scripts;
  /** @var string '1' leaves out the commands that the ignore list of the target leaves out of the analysis, the default */
  public $hide_ignored = '1';
  /** @var string '1' leaves out the programs the analysis does not count, the default. One that started a program that
   *   is listed stays, so that it is not without its parent */
  public $hide_not_analyzed = '1';
  /** @var array the time in ns from which the analysis counts the programs of each bundle ('' for a session),
   *   features.exec.counted_from */
  public $countedFrom = [];
  /** @var array[] the entries of AuditTargetIgnore::forTarget(), for hide_ignored */
  public $ignoreEntries = [];
  /** @var int AuditTargetIgnore::startMs(), the programs started before it are not listed */
  public $ignoreStartMs = 0;
  public $exe;
  public $cmd;
  /** @var array[] the rows by their id, see tree() */
  private $rows = [];
  /** @var array[] id of a row => the ids of the rows below it */
  private $children = [];

  public function rules()
  {
    return [
      [['uid', 'pid', 'ppid', 'pts', 'bundle', 'exe', 'cmd', 'hide_healthcheck', 'hide_scripts', 'hide_ignored', 'hide_not_analyzed'], 'safe'],
    ];
  }

  /**
   * @return bool true when a column of the programs is filtered
   */
  public function hasFilter()
  {
    foreach (['uid', 'pid', 'ppid', 'pts', 'exe', 'cmd'] as $a) {
      if ($this->$a !== null && trim((string)$this->$a) !== '') {
        return true;
      }
    }
    return false;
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
   * Put each program below its parent: the nearest program above it, by its ppid and its parents chain. The
   * programs started before $ignoreStartMs are not listed. Programs that share a parent that has no command
   * in the bundle so far (it was only forked, or started before the recording) are below one row for it.
   * @param array $rows rows of AuditBundle::execList(), each with the key n set to its position
   * @return int[]|string[] the ids of the rows without a parent in the list
   */
  private function tree($rows)
  {
    $ignored = AuditTargetIgnore::ignoredRows($rows, $this->hide_ignored === '1' ? $this->ignoreEntries : [], $this->ignoreStartMs);
    $recorded = [];
    $only = is_string($this->bundle) ? trim($this->bundle) : '';
    $hidden = ['HEALTHCHECK' => $this->hide_healthcheck === '1', 'SCRIPT' => $this->hide_scripts === '1'];
    $this->rows = $this->children = [];
    $top = [];
    $shared = [];
    // the last program of each process so far, a pid can be used again
    $last = [];
    foreach ($rows as $r) {
      $recorded[$r['bundle'] ?? ''][$r['tgid']] = true;
      if (isset($ignored[$r['n']]) || !empty($hidden[$r['group']]) || ($only !== '' && ($r['bundle'] ?? '') !== $only)) {
        continue;
      }
      $id = $r['n'];
      $bundle = $r['bundle'] ?? '';
      $this->rows[$id] = $r;
      $parent = null;
      foreach ($r['ancestors'] as $a) {
        if ($a !== $r['tgid'] && isset($last[$bundle][$a])) {
          $parent = $last[$bundle][$a];
          break;
        }
      }
      if ($parent !== null) {
        $this->children[$parent][] = $id;
      } elseif ($r['ppid'] !== null && !isset($recorded[$bundle][$r['ppid']])) {
        $shared[$bundle . ':' . $r['ppid']][] = $id;
      } else {
        $top[] = $id;
      }
      $last[$bundle][$r['tgid']] = $id;
    }
    if ($this->hide_not_analyzed === '1') {
      // from the last program to the first: the ones below a program come after it
      foreach (array_reverse(array_keys($this->rows)) as $id) {
        $from = $this->countedFrom[$this->rows[$id]['bundle'] ?? ''] ?? null;
        if (isset($this->children[$id])) {
          $this->children[$id] = array_values(array_filter($this->children[$id], function ($c) {
            return isset($this->rows[$c]);
          }));
        }
        if ($from !== null && $this->rows[$id]['ns'] < $from && empty($this->children[$id])) {
          unset($this->rows[$id], $this->children[$id]);
        }
      }
      $listed = function ($id) {
        return isset($this->rows[$id]);
      };
      $top = array_values(array_filter($top, $listed));
      foreach ($shared as $k => $ids) {
        $shared[$k] = array_values(array_filter($ids, $listed));
      }
    }
    foreach (array_filter($shared) as $ids) {
      if (count($ids) === 1) {
        $top[] = $ids[0];
        continue;
      }
      $r = $this->rows[$ids[0]];
      $id = 'p' . $ids[0];
      // comm(tgid) of the parent, from the parents chain
      $name = strpos($r['parents'], '(' . $r['ppid'] . ')') > 0 ? strstr($r['parents'], '(' . $r['ppid'] . ')', true) : '';
      $this->rows[$id] = ['id' => $id, 'pid' => $r['ppid'], 'ppid' => $r['ancestors'][1] ?? '', 'parents' => '', 'uid' => '',
        'pts' => '', 'exe' => '', 'cmd' => trim($name . ' (no command recorded)')] + $r;
      $this->children[$id] = $ids;
      $top[] = $id;
    }
    return $top;
  }

  /**
   * @param int[]|string[] $ids
   * @param array $config of the provider
   * @return ArrayDataProvider the rows, the ones of the page each with the programs below it: how many (below)
   *   and the rows with its own (members)
   */
  private function provider(array $ids, array $config)
  {
    $provider = new ArrayDataProvider($config + ['key' => function ($r) {
      return $r['id'] ?? $r['n'];
    }, 'allModels' => array_map(function ($id) {
      return $this->rows[$id];
    }, $ids)]);
    $out = [];
    foreach ($provider->getKeys() as $id) {
      $members = $this->members($id);
      $out[] = $this->rows[$id] + ['id' => $id, 'members' => $members, 'below' => count($members) - (is_int($id) ? 1 : 0)];
    }
    $provider->setModels($out);
    return $provider;
  }

  /**
   * @param int|string $id of a row
   * @return array[] the row, when it is a program, and the programs below it
   */
  private function members($id)
  {
    $out = is_int($id) ? [$this->rows[$id]] : [];
    $todo = $this->children[$id] ?? [];
    while ($todo) {
      $i = array_pop($todo);
      $out[] = $this->rows[$i];
      foreach ($this->children[$i] ?? [] as $c) {
        $todo[] = $c;
      }
    }
    return $out;
  }

  /**
   * The programs without a parent in the list, or the ones that match the filters of the columns.
   * @param array $rows rows of AuditBundle::execList(), each with the key n set to its position
   * @param array $params request parameters
   * @return ArrayDataProvider
   */
  public function search($rows, $params)
  {
    $this->load($params);
    $ids = $this->tree($rows);
    if ($this->hasFilter()) {
      $ids = [];
      foreach ($this->rows as $id => $r) {
        if ($id === $r['n'] && $this->matches($r, ['uid', 'pid', 'ppid'], ['exe', 'cmd'])) {
          $ids[] = $id;
        }
      }
    }
    return $this->provider($ids, [
      'pagination' => ['pageSize' => self::PAGE_SIZE],
      'sort' => [
        'defaultOrder' => ['n' => SORT_ASC],
        'attributes' => ['n', 'offset', 'gap', 'uid', 'pid', 'ppid', 'pts', 'exe', 'cmd'],
      ],
    ]);
  }

  /**
   * The programs that a row of search() started, in time order.
   * @param array $rows as for search()
   * @param array $params request parameters
   * @param string $id the id of the row
   * @return ArrayDataProvider
   */
  public function children($rows, $params, $id)
  {
    $this->load($params);
    $this->tree($rows);
    return $this->provider($this->children[$id] ?? [], ['pagination' => ['pageSize' => self::PAGE_SIZE, 'page' => 0]]);
  }

  /**
   * A row of search() or children() and the programs below it, in time order.
   * @param array $rows as for search()
   * @param array $params request parameters
   * @param string $id the id of the row
   * @return array[]
   */
  public function withChildren($rows, $params, $id)
  {
    $this->load($params);
    $this->tree($rows);
    $id = ctype_digit($id) ? (int)$id : $id;
    $out = isset($this->rows[$id]) ? $this->members($id) : [];
    usort($out, function ($a, $b) {
      return $a['n'] <=> $b['n'];
    });
    return $out;
  }
}
