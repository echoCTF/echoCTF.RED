<?php

namespace app\modules\frontend\models;

use Yii;

/**
 * This is the model class for table "grouping_filter".
 *
 * A filter maps a pattern to a grouping (player.academic) on signup.
 * The filter with the lowest priority (then lowest id) that matches wins.
 *
 * @property int $id
 * @property string $name
 * @property string $filter One of CIDR, EMAIL, USERNAME
 * @property string $value IPv4 CIDR for CIDR, full regexp (delimiters and flags) for EMAIL and USERNAME
 * @property int $grouping
 * @property int $priority
 */
class GroupingFilter extends \yii\db\ActiveRecord
{
  const FILTER_CIDR = 'CIDR';
  const FILTER_EMAIL = 'EMAIL';
  const FILTER_USERNAME = 'USERNAME';
  const VALUE_MAX_LENGTH = 255;

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping_filter';
  }

  /**
   * @return array filter types indexed by their value
   */
  public static function filterTypes()
  {
    return [
      self::FILTER_CIDR => self::FILTER_CIDR,
      self::FILTER_EMAIL => self::FILTER_EMAIL,
      self::FILTER_USERNAME => self::FILTER_USERNAME,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['name', 'value'], 'trim'],
      [['name', 'filter', 'value', 'grouping'], 'required'],
      [['name'], 'string', 'max' => 255],
      [['filter'], 'in', 'range' => array_keys(self::filterTypes())],
      [['value'], 'string', 'max' => self::VALUE_MAX_LENGTH],
      [['grouping'], 'integer', 'min' => 0, 'max' => 127],
      [['priority'], 'integer'],
      [['priority'], 'default', 'value' => 0],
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
      'filter' => Yii::t('app', 'Filter Type'),
      'value' => Yii::t('app', 'Value'),
      'grouping' => Yii::t('app', 'Grouping'),
      'priority' => Yii::t('app', 'Priority'),
    ];
  }
}
