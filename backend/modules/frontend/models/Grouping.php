<?php

namespace app\modules\frontend\models;

use Yii;
use app\modules\content\models\News;
use app\modules\settings\models\Sysconfig;

/**
 * This is the model class for table "grouping".
 *
 * `id` is the value of player.academic and team.academic, 0 is the public group.
 * The table populates the `academic_*` sysconfig keys: saving writes the keys
 * of the grouping, deleting removes them, and both set `academic_grouping` to
 * the number of groupings.
 *
 * Deleting moves its players and teams to group 0 and deletes its filters,
 * limit and news. Group 0 cannot be deleted.
 *
 * @property int $id
 * @property string $name
 * @property string $long
 * @property string $short
 * @property string $icon
 */
class Grouping extends \yii\db\ActiveRecord
{
  /** @var array sysconfig key suffix => attribute */
  const SYSCONFIG_KEYS = ['' => 'name', 'long' => 'long', 'short' => 'short', 'icon' => 'icon'];

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['name', 'long', 'short', 'icon'], 'trim'],
      [['name'], 'required'],
      [['long', 'short', 'icon'], 'default', 'value' => ''],
      [['name', 'long', 'short', 'icon'], 'string', 'max' => 255],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'name' => Yii::t('app', 'Name'),
      'long' => Yii::t('app', 'Long name'),
      'short' => Yii::t('app', 'Short name'),
      'icon' => Yii::t('app', 'Icon'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function transactions()
  {
    return [self::SCENARIO_DEFAULT => self::OP_ALL];
  }

  /**
   * @return array grouping id => short name, ordered by id
   */
  public static function shortNames()
  {
    return static::find()->select(['short', 'id'])->orderBy(['id' => SORT_ASC])->indexBy('id')->column();
  }

  /**
   * @return int[] the ids of the groupings, ordered
   */
  public static function ids()
  {
    return array_map('intval', static::find()->select('id')->orderBy(['id' => SORT_ASC])->column());
  }

  /**
   * @param int $id
   * @return int the id of the grouping after $id, the first one after the last
   */
  public static function nextId($id)
  {
    $ids = static::ids();
    foreach ($ids as $next) {
      if ($next > (int) $id) {
        return $next;
      }
    }
    return $ids[0] ?? 0;
  }

  /**
   * Inserts the groupings of the `academic_N` sysconfig keys that are not in
   * the table, keeping their id, and sets `academic_grouping` to the number of
   * groupings. An empty name is filled with the long name. Groupings already in
   * the table are not changed.
   *
   * @return int the number of groupings imported
   */
  public static function importFromSysconfig()
  {
    $keys = Sysconfig::find()->select(['val', 'id'])->where(['like', 'id', 'academic_'])->indexBy('id')->column();
    $rows = [];
    foreach ($keys as $key => $val) {
      if (preg_match('/^academic_(\d+)(long|short|icon)?$/', $key, $match)) {
        $rows[(int) $match[1]][self::SYSCONFIG_KEYS[$match[2] ?? '']] = (string) $val;
      }
    }
    $rows = array_diff_key($rows, array_flip(static::ids()));
    if ($rows === []) {
      return 0;
    }
    static::getDb()->transaction(function ($db) use ($rows) {
      foreach ($rows as $id => $attributes) {
        if (($attributes['name'] ?? '') === '') {
          $attributes['name'] = $attributes['long'] ?? '';
        }
        $db->createCommand()->insert(static::tableName(), ['id' => $id] + $attributes)->execute();
      }
      (new static())->updateCount();
    });
    return count($rows);
  }

  /**
   * {@inheritdoc}
   */
  public function beforeSave($insert)
  {
    if ($insert) {
      $max = static::find()->max('id');
      $this->id = $max === null ? 0 : (int) $max + 1;
    }
    return parent::beforeSave($insert);
  }

  /**
   * {@inheritdoc}
   */
  public function afterSave($insert, $changedAttributes)
  {
    parent::afterSave($insert, $changedAttributes);
    foreach (self::SYSCONFIG_KEYS as $suffix => $attribute) {
      Yii::$app->sys->{'academic_' . $this->id . $suffix} = (string) $this->$attribute;
    }
    $this->updateCount();
  }

  /**
   * {@inheritdoc}
   */
  public function beforeDelete()
  {
    if ((int) $this->id === 0) {
      return false;
    }
    return parent::beforeDelete();
  }

  /**
   * {@inheritdoc}
   */
  public function afterDelete()
  {
    parent::afterDelete();
    $db = static::getDb();
    // bulk updates, a player save would remove team members
    $db->createCommand()->update('player', ['academic' => 0], ['academic' => $this->id])->execute();
    $db->createCommand()->update('team', ['academic' => 0], ['academic' => $this->id])->execute();
    GroupingFilter::deleteAll(['grouping' => $this->id]);
    GroupingLimit::deleteAll(['grouping' => $this->id]);
    News::deleteAll(['grouping' => $this->id]);
    Sysconfig::deleteAll(['id' => array_map(function ($suffix) {
      return 'academic_' . $this->id . $suffix;
    }, array_keys(self::SYSCONFIG_KEYS))]);
    $this->updateCount();
  }

  /**
   * Sets the `academic_grouping` sysconfig key to the number of groupings
   */
  protected function updateCount()
  {
    Yii::$app->sys->academic_grouping = (string) static::find()->count();
  }
}
