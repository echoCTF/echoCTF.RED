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

  /** @var string the bundle of a pair, its events are listed one bundle after the other */
  public $bundle;
  public $kind;
  public $stream;
  public $text;

  public function rules()
  {
    return [
      [['bundle', 'kind', 'stream', 'text'], 'safe'],
    ];
  }

  /**
   * @return bool true when any filter is set
   */
  public function hasFilter()
  {
    foreach (['bundle', 'kind', 'stream', 'text'] as $a) {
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
    $bundle = trim((string)$this->bundle);
    $kind = trim((string)$this->kind);
    $stream = trim((string)$this->stream);
    $text = trim((string)$this->text);
    $rows = array_values(array_filter($rows, function ($r) use ($bundle, $kind, $stream, $text) {
      if ($bundle !== '' && (string)($r['bundle'] ?? '') !== $bundle) {
        return false;
      }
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
        'attributes' => [
          // the events of a bundle stay in their order
          'bundle' => ['asc' => ['bundle' => SORT_ASC, 'n' => SORT_ASC], 'desc' => ['bundle' => SORT_DESC, 'n' => SORT_ASC]],
          'n', 't', 'kind', 'stream', 'bytes', 'uid', 'peer', 'text',
        ],
      ],
    ]);
  }
}
