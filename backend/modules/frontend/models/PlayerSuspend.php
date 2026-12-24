<?php

namespace app\modules\frontend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "player_suspend".
 *
 * @property int $player_id
 * @property string|null $message shown to the suspended player together with the default message
 * @property string|null $reason for the administrators only
 * @property string $type TYPE_MANUAL or TYPE_INACTIVITY
 * @property string|null $created_at
 *
 * @property Player $player
 */
class PlayerSuspend extends \yii\db\ActiveRecord
{
  /** @var string suspended by an administrator */
  const TYPE_MANUAL = 'manual';

  /** @var string suspended by the `player/suspend-inactive` command */
  const TYPE_INACTIVITY = 'inactivity';

  /**
   * @return array the suspension types, value => label
   */
  public static function types()
  {
    return [
      self::TYPE_MANUAL => Yii::t('app', 'Manual'),
      self::TYPE_INACTIVITY => Yii::t('app', 'Inactivity'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'player_suspend';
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
        'updatedAtAttribute' => false,
        'value' => new Expression('NOW()'),
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['player_id'], 'required'],
      [['player_id'], 'integer'],
      [['player_id'], 'unique'],
      [['message', 'reason'], 'string'],
      [['message', 'reason'], 'trim'],
      [['message', 'reason'], 'default', 'value' => null],
      [['type'], 'default', 'value' => self::TYPE_MANUAL],
      [['type'], 'in', 'range' => array_keys(self::types())],
      [['player_id'], 'exist', 'skipOnError' => true, 'targetClass' => Player::class, 'targetAttribute' => ['player_id' => 'id']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'player_id' => Yii::t('app', 'Player'),
      'message' => Yii::t('app', 'Message for the player'),
      'reason' => Yii::t('app', 'Reason (administrators only)'),
      'type' => Yii::t('app', 'Type'),
      'created_at' => Yii::t('app', 'Created at'),
    ];
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayer()
  {
    return $this->hasOne(Player::class, ['id' => 'player_id']);
  }

  /**
   * Saves the suspension, sets the status of the player to suspended and deletes the SSL keys of the player, in one transaction.
   * @return bool whether the suspension was saved
   */
  public function suspend()
  {
    $transaction = Yii::$app->db->beginTransaction();
    try {
      $player = Player::findOne($this->player_id);
      if ($player === null || !$this->save()) {
        $transaction->rollBack();
        return false;
      }
      $player->updateAttributes(['status' => Player::STATUS_SUSPENDED]);
      PlayerSsl::deleteAll(['player_id' => $this->player_id]);
      $player->endSubscription();
      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();
      $this->addError('player_id', $e->getMessage());
      return false;
    }

    return true;
  }
}
