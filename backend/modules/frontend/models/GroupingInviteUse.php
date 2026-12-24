<?php

namespace app\modules\frontend\models;

use yii\db\Expression;

/**
 * This is the model class for table "grouping_invite_use", a player who joined
 * through an invite link. Saving and deleting keep the uses of the invite.
 *
 * @property int $id
 * @property int $invite_id
 * @property int $player_id
 * @property string $used_at
 */
class GroupingInviteUse extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping_invite_use';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['invite_id', 'player_id'], 'required'],
      [['invite_id', 'player_id'], 'integer'],
      [['invite_id'], 'exist', 'targetClass' => GroupingInvite::class, 'targetAttribute' => ['invite_id' => 'id']],
      [['player_id'], 'exist', 'targetClass' => Player::class, 'targetAttribute' => ['player_id' => 'id']],
      [['invite_id'], 'validateSingleUse'],
      [['used_at'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
    ];
  }

  public function validateSingleUse($attribute)
  {
    $invite = GroupingInvite::findOne($this->invite_id);
    $moved = $this->isNewRecord || (int) $this->getOldAttribute('invite_id') !== (int) $this->invite_id;
    if ($moved && $invite !== null && (int) $invite->single_use === 1 && $invite->uses > 0) {
      $this->addError($attribute, \Yii::t('app', 'This single use invite is already used.'));
    }
  }

  public function getInvite()
  {
    return $this->hasOne(GroupingInvite::class, ['id' => 'invite_id']);
  }

  public function getPlayer()
  {
    return $this->hasOne(Player::class, ['id' => 'player_id']);
  }

  public function beforeSave($insert)
  {
    if (!$this->used_at) {
      $this->used_at = new Expression('NOW()');
    }
    return parent::beforeSave($insert);
  }

  public function afterSave($insert, $changedAttributes)
  {
    parent::afterSave($insert, $changedAttributes);
    if ($insert) {
      GroupingInvite::updateAllCounters(['uses' => 1], ['id' => $this->invite_id]);
    } elseif (isset($changedAttributes['invite_id']) && (int) $changedAttributes['invite_id'] !== (int) $this->invite_id) {
      GroupingInvite::updateAllCounters(['uses' => -1], ['and', ['id' => $changedAttributes['invite_id']], ['>', 'uses', 0]]);
      GroupingInvite::updateAllCounters(['uses' => 1], ['id' => $this->invite_id]);
    }
  }

  public function afterDelete()
  {
    parent::afterDelete();
    GroupingInvite::updateAllCounters(['uses' => -1], ['and', ['id' => $this->invite_id], ['>', 'uses', 0]]);
  }
}
