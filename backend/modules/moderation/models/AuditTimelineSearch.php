<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;

/**
 * Filter and sort of the timeline events of an audit session.
 * The events are read from timeline.jsonl, so the filtering is done on the array.
 */
class AuditTimelineSearch extends Model
{
  const PAGE_SIZE = 500;
  const KINDS = ['EXEC' => 'EXEC', 'IN' => 'IN', 'OUT' => 'OUT', 'SIZE' => 'SIZE', 'GAP' => 'GAP'];

  public $kind;
  public $stream;
  public $text;

  public function rules()
  {
    return [
      [['kind', 'stream', 'text'], 'safe'],
    ];
  }

  /**
   * @return bool true when any filter is set
   */
  public function hasFilter()
  {
    foreach (['kind', 'stream', 'text'] as $a) {
      if ($this->$a !== null && trim((string)$this->$a) !== '') {
        return true;
      }
    }
    return false;
  }

  /**
   * @param array $rows rows of AuditBundle::timelineList()
   * @param array $params request parameters
   * @return ArrayDataProvider
   */
  public function search($rows, $params)
  {
    $this->load($params);
    $kind = trim((string)$this->kind);
    $stream = trim((string)$this->stream);
    $text = trim((string)$this->text);
    $rows = array_values(array_filter($rows, function ($r) use ($kind, $stream, $text) {
      if ($kind !== '' && $r['kind'] !== $kind) {
        return false;
      }
      if ($stream !== '' && $r['stream'] !== $stream) {
        return false;
      }
      return $text === '' || mb_stripos((string)$r['text'], $text) !== false;
    }));

    return new ArrayDataProvider([
      'allModels' => $rows,
      'key' => 'n',
      // the commands grid on the same page uses the default page and sort parameters
      'pagination' => ['pageSize' => self::PAGE_SIZE, 'pageParam' => 'timeline-page'],
      'sort' => [
        'sortParam' => 'timeline-sort',
        'defaultOrder' => ['n' => SORT_ASC],
        'attributes' => ['n', 't', 'kind', 'stream', 'bytes', 'uid', 'peer', 'text'],
      ],
    ]);
  }
}
