<?php

namespace app\modules\frontend\models;

/**
 * This is the model class for table "grouping_filter_request".
 *
 * @property int $id
 * @property int $grouping_id
 * @property string $filter
 * @property string $value
 * @property string $status
 */
class GroupingFilterRequest extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping_filter_request';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['grouping_id', 'filter', 'value'], 'required'],
      [['grouping_id'], 'integer', 'min' => 1],
      [['grouping_id'], 'exist', 'targetClass' => Grouping::class, 'targetAttribute' => ['grouping_id' => 'id'], 'filter' => ['not', ['player_id' => null]], 'message' => \Yii::t('app', 'This grouping has no owner.')],
      [['filter'], 'in', 'range' => ['CIDR', 'EMAIL', 'USERNAME']],
      [['value'], 'trim'],
      [['value'], 'string', 'max' => 100],
      [['value'], 'match', 'pattern' => '/^((25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(25[0-5]|2[0-4]\d|1?\d?\d)(\/([1-9]|[12]\d|3[0-2]))?$/', 'when' => function ($model) {
        return $model->filter === 'CIDR';
      }, 'enableClientValidation' => false],
      [['value'], 'match', 'pattern' => '/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i', 'when' => function ($model) {
        return $model->filter === 'EMAIL';
      }, 'enableClientValidation' => false],
      [['value'], 'match', 'pattern' => '/^[a-z0-9]{1,32}$/i', 'when' => function ($model) {
        return $model->filter === 'USERNAME';
      }, 'enableClientValidation' => false],
    ];
  }

  public function beforeSave($insert)
  {
    if ($insert) {
      $this->created_at = new \yii\db\Expression('NOW()');
    }
    return parent::beforeSave($insert);
  }

  public function getGrouping()
  {
    return $this->hasOne(Grouping::class, ['id' => 'grouping_id']);
  }

  /**
   * @return string the value of the grouping filter of this request
   */
  public function getFilterValue()
  {
    if ($this->filter === 'EMAIL') {
      return '/@' . preg_quote($this->value, '/') . '$/i';
    }
    if ($this->filter === 'USERNAME') {
      return '/^' . preg_quote($this->value, '/') . '/i';
    }
    return $this->value;
  }

  /**
   * Creates the grouping filter of the request. Existing players are not moved.
   * @return bool
   */
  public function approve()
  {
    return static::getDb()->transaction(function () {
      $filter = new GroupingFilter([
        'name' => 'Community ' . $this->grouping_id . ' ' . $this->filter,
        'filter' => $this->filter,
        'value' => $this->filterValue,
        'grouping' => $this->grouping_id,
        'priority' => 0,
      ]);
      if (!$filter->save()) {
        return false;
      }
      $this->updateAttributes(['status' => 'approved']);
      return true;
    });
  }
}
