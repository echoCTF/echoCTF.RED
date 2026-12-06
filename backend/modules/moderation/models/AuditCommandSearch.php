<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;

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
  public $comm;
  public $cmd;

  public function rules()
  {
    return [
      [['uid', 'pid', 'ppid', 'pts', 'comm', 'cmd'], 'safe'],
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
    return false;
  }

  /**
   * @param array $rows rows of AuditBundle::execList(), each with the key n set to its position
   * @param array $params request parameters
   * @return ArrayDataProvider
   */
  public function search($rows, $params)
  {
    $this->load($params);
    $exact = ['uid', 'pid', 'ppid'];
    $like = ['comm', 'cmd'];
    $rows = array_values(array_filter($rows, function ($r) use ($exact, $like) {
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
    }));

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
