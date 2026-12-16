<?php

namespace app\modules\frontend\models;

/**
 * This is the model class for table "player_inactivity_notice".
 *
 * A row means the player was warned by mail that the account is about to be
 * suspended for inactivity.
 *
 * @property int $player_id
 * @property string $warned_at
 *
 * @property Player $player
 */
class PlayerInactivityNotice extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'player_inactivity_notice';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['player_id', 'warned_at'], 'required'],
      [['player_id'], 'integer'],
      [['warned_at'], 'safe'],
      [['player_id'], 'unique'],
      [['player_id'], 'exist', 'skipOnError' => true, 'targetClass' => Player::class, 'targetAttribute' => ['player_id' => 'id']],
    ];
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayer()
  {
    return $this->hasOne(Player::class, ['id' => 'player_id']);
  }
}
