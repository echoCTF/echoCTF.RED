<?php

namespace app\modules\frontend\models;

/**
 * This is the model class for table "grouping_invite".
 *
 * @property int $id
 * @property int $grouping_id
 * @property string $token
 * @property int $single_use
 * @property int $uses
 * @property string $created_at
 */
class GroupingInvite extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping_invite';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['grouping_id'], 'required'],
      [['grouping_id'], 'integer', 'min' => 1],
      [['grouping_id'], 'exist', 'targetClass' => Grouping::class, 'targetAttribute' => ['grouping_id' => 'id']],
      [['single_use'], 'boolean'],
      [['single_use'], 'default', 'value' => 0],
    ];
  }

  public function beforeSave($insert)
  {
    if ($insert) {
      if ($this->token === null) {
        $this->token = \Yii::$app->security->generateRandomString(32);
      }
      $this->created_at = new \yii\db\Expression('NOW()');
    }
    return parent::beforeSave($insert);
  }

  public function getGrouping()
  {
    return $this->hasOne(Grouping::class, ['id' => 'grouping_id']);
  }

  /**
   * @return string the link that the player opens
   */
  public function getLink()
  {
    return 'https://' . \Yii::$app->sys->offense_domain . '/join/' . $this->token;
  }

  public function afterDelete()
  {
    parent::afterDelete();
    static::getDb()->createCommand()->delete('grouping_invite_use', ['invite_id' => $this->id])->execute();
  }
}
