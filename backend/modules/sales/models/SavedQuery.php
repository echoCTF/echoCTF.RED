<?php

namespace app\modules\sales\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use app\modules\sales\components\QuerySql;

/**
 * This is the model class for table "saved_query".
 *
 * A read-only business query of the Sales, Saved Queries page.
 *
 * @property string $id The key shown on the page and used by the promo campaigns, for example P1
 * @property string $query_group The heading the query is listed under
 * @property string $title
 * @property string|null $description
 * @property string $query_sql A single SELECT
 * @property int $show_chart 1 draws the chart of the Run page, 0 shows the table only
 * @property int $sort_order
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class SavedQuery extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'saved_query';
  }

  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return [
      [
        'class' => TimestampBehavior::class,
        'createdAtAttribute' => 'created_at',
        'updatedAtAttribute' => 'updated_at',
        'value' => new Expression('NOW()'),
      ],
    ];
  }

  /**
   * @return array id => [group, title, description, sql, show_chart] of every query, in page order
   */
  public static function all()
  {
    $queries = [];
    foreach (static::find()->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])->asArray()->all() as $row) {
      $queries[$row['id']] = [
        'group' => $row['query_group'],
        'title' => $row['title'],
        'description' => (string) $row['description'],
        'sql' => $row['query_sql'],
        'show_chart' => (bool) ($row['show_chart'] ?? true),
      ];
    }

    return $queries;
  }

  /**
   * @return string[] the groups that queries are listed under
   */
  public static function groups()
  {
    return static::find()->select('query_group')->distinct()->orderBy('query_group')->column();
  }

  /**
   * Runs a query in a read only transaction, so nothing it contains can change data
   *
   * @param string $sql the SQL of a saved query
   * @param string|null $start Y-m-d, used by a query with the placeholder :start, the default range when null
   * @param string|null $end Y-m-d (not included), used by a query with the placeholder :end, the default range when null
   * @return array the rows
   */
  public static function fetchRows($sql, $start = null, $end = null)
  {
    $db = Yii::$app->db;
    list($sql, $params) = QuerySql::bind($sql, $start, $end);
    $db->createCommand('START TRANSACTION READ ONLY')->execute();
    try {
      return $db->createCommand($sql, $params)->queryAll();
    } finally {
      $db->createCommand('ROLLBACK')->execute();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['id', 'query_group', 'title', 'description', 'query_sql'], 'trim'],
      [['id', 'query_group', 'title', 'query_sql'], 'required'],
      [['id'], 'match', 'pattern' => '/^[A-Z][A-Z0-9]{0,15}$/', 'message' => Yii::t('app', 'Use 1 to 16 uppercase letters or digits, starting with a letter, for example P4.')],
      [['id'], 'unique'],
      [['id'], 'validateKeyUnchanged'],
      [['query_group'], 'string', 'max' => 100],
      // the autocomplete widget puts the saved group into a JavaScript string
      [['query_group'], 'match', 'pattern' => '/^[^\'"\\\\<>]+$/', 'message' => Yii::t('app', 'The group cannot contain quotes, backslashes, < or >.')],
      [['title'], 'string', 'max' => 255],
      [['description'], 'string', 'max' => 2000],
      [['description'], 'default', 'value' => null],
      [['show_chart'], 'boolean'],
      [['show_chart'], 'default', 'value' => 1],
      [['query_sql'], 'validateSql'],
    ];
  }

  /**
   * The key is used by the promo campaigns and by the links of the page
   * @param string $attribute
   */
  public function validateKeyUnchanged($attribute)
  {
    if (!$this->isNewRecord && $this->getOldAttribute('id') !== $this->id) {
      $this->addError($attribute, Yii::t('app', 'The key cannot change.'));
    }
  }

  /**
   * The SQL is a single SELECT that the database accepts
   * @param string $attribute
   */
  public function validateSql($attribute)
  {
    try {
      $this->$attribute = QuerySql::clean($this->$attribute);
    } catch (\InvalidArgumentException $e) {
      $this->addError($attribute, Yii::t('app', $e->getMessage()));
      return;
    }
    $db = Yii::$app->db;
    try {
      $db->createCommand('START TRANSACTION READ ONLY')->execute();
      try {
        list($sql, $params) = QuerySql::bind($this->$attribute);
        $db->createCommand('EXPLAIN ' . $sql, $params)->queryAll();
      } finally {
        $db->createCommand('ROLLBACK')->execute();
      }
    } catch (\Throwable $e) {
      $this->addError($attribute, Yii::t('app', 'The database does not accept the query: {error}', ['error' => strtok($e->getMessage(), "\n")]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function beforeSave($insert)
  {
    if ($insert) {
      $this->sort_order = 1 + (int) static::find()->max('sort_order');
    }

    return parent::beforeSave($insert);
  }

  /**
   * @return int the promo campaigns that use the query for their players
   */
  public function getCampaignCount()
  {
    return (int) PromoCampaign::find()->where(['query_id' => $this->id])->count();
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'Key'),
      'query_group' => Yii::t('app', 'Group'),
      'title' => Yii::t('app', 'Title'),
      'description' => Yii::t('app', 'Description'),
      'query_sql' => Yii::t('app', 'SQL'),
      'show_chart' => Yii::t('app', 'Show chart'),
      'sort_order' => Yii::t('app', 'Order'),
      'created_at' => Yii::t('app', 'Created'),
      'updated_at' => Yii::t('app', 'Updated'),
    ];
  }
}
