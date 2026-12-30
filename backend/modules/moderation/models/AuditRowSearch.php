<?php

namespace app\modules\moderation\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;

/**
 * Header filters and sort of a list of rows of an audit session that is built in memory (the
 * actions of the summary, the commands of the story). A row is an array with
 * 'what' (string), 'whats' (string[], the values the filter of 'what' finds it by, when more than 'what'), 'uids' (string[], ['-'] when none), 'uid' (the uids as shown) and, for the
 * story, 'inputs' (string[], the input types) and 'input' (the same as shown). 'handler' is the name of
 * the shell handler that sent the line, null when it is not known.
 * The filters are dropdowns of the values the rows have.
 */
class AuditRowSearch extends Model
{
  const PAGE_SIZE = 200;

  public $what;
  public $uid;
  public $input;
  private $prefix;

  /**
   * @param string $prefix names the form and the sort and page parameters, so grids do not clash
   */
  public function __construct($prefix, $config = [])
  {
    $this->prefix = $prefix;
    parent::__construct($config);
  }

  public function formName()
  {
    return ucfirst($this->prefix) . 'Search';
  }

  public function rules()
  {
    return [
      [['what', 'uid', 'input'], 'safe'],
    ];
  }

  /**
   * @param array[] $rows
   * @return string[] the values of 'whats', else of 'what', the rows have, as dropdown items
   */
  public static function whatOptions(array $rows)
  {
    return self::setOptions(array_map(function ($r) {
      return $r['whats'] ?? [$r['what']];
    }, $rows));
  }

  /**
   * @param array[] $rows
   * @return string[] the input types the rows have, as dropdown items
   */
  public static function inputOptions(array $rows)
  {
    return self::setOptions(array_column($rows, 'inputs'));
  }

  private static function setOptions(array $sets)
  {
    $v = array_unique(array_merge([], ...$sets));
    sort($v);
    return $v ? array_combine($v, $v) : [];
  }

  /**
   * @param array[] $rows
   * @return string[] the uids the rows have, as dropdown items
   */
  public static function uidOptions(array $rows)
  {
    $v = [];
    foreach ($rows as $r) {
      foreach ($r['uids'] as $u) {
        $v[$u] = $u;
      }
    }
    ksort($v, SORT_NATURAL);
    return $v;
  }

  /**
   * @param array[] $rows
   * @param array $params request parameters
   * @return ArrayDataProvider
   */
  public function search(array $rows, $params)
  {
    $this->load($params);
    $what = trim((string)$this->what);
    $uid = trim((string)$this->uid);
    $input = trim((string)$this->input);
    $rows = array_values(array_filter($rows, function ($r) use ($what, $uid, $input) {
      return ($what === '' || in_array($what, $r['whats'] ?? [$r['what']], true)) && ($uid === '' || in_array($uid, $r['uids'], true))
        && ($input === '' || in_array($input, $r['inputs'] ?? [], true));
    }));

    return new ArrayDataProvider([
      'allModels' => $rows,
      'key' => 'n',
      'pagination' => ['pageSize' => self::PAGE_SIZE, 'pageParam' => $this->prefix . '-page'],
      'sort' => [
        'sortParam' => $this->prefix . '-sort',
        'defaultOrder' => ['n' => SORT_ASC],
        'attributes' => ['n', 't', 'what', 'uid', 'input'],
      ],
    ]);
  }
}
