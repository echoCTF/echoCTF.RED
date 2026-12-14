<?php

namespace app\modules\sales\models;

use Yii;
use app\modules\frontend\models\Player;

/**
 * This is the model class for table "subscription_cancellation".
 *
 * @property int $id
 * @property int $player_id
 * @property string $subscription_id
 * @property string|null $reason
 * @property string|null $feedback
 * @property string|null $comment
 * @property string $created_at
 * @property string $updated_at
 *
 * @property Player $player
 */
class SubscriptionCancellation extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'subscription_cancellation';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['player_id', 'subscription_id'], 'required'],
      [['player_id'], 'integer'],
      [['comment'], 'string'],
      [['subscription_id'], 'string', 'max' => 255],
      [['reason', 'feedback'], 'string', 'max' => 64],
      [['created_at', 'updated_at'], 'safe'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'player_id' => Yii::t('app', 'Player ID'),
      'subscription_id' => Yii::t('app', 'Subscription ID'),
      'reason' => Yii::t('app', 'Reason'),
      'feedback' => Yii::t('app', 'Feedback'),
      'comment' => Yii::t('app', 'Comment'),
      'created_at' => Yii::t('app', 'Created At'),
      'updated_at' => Yii::t('app', 'Updated At'),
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
