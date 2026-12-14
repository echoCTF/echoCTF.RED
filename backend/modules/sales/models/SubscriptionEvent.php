<?php

namespace app\modules\sales\models;

use Yii;
use app\modules\frontend\models\Player;

/**
 * This is the model class for table "subscription_event".
 *
 * @property int $id
 * @property int $player_id
 * @property string $type page_view or checkout_start
 * @property string|null $price_id
 * @property string $created_at
 *
 * @property Player $player
 * @property Price|null $price
 */
class SubscriptionEvent extends \yii\db\ActiveRecord
{
  const TYPES = [
    'page_view' => 'Page view',
    'checkout_start' => 'Checkout start',
  ];

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'subscription_event';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['player_id', 'type'], 'required'],
      [['player_id'], 'integer'],
      [['type'], 'in', 'range' => array_keys(self::TYPES)],
      [['price_id'], 'string', 'max' => 255],
      [['created_at'], 'safe'],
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
      'type' => Yii::t('app', 'Type'),
      'price_id' => Yii::t('app', 'Price ID'),
      'created_at' => Yii::t('app', 'Created At'),
    ];
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPrice()
  {
    return $this->hasOne(Price::class, ['id' => 'price_id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayer()
  {
    return $this->hasOne(Player::class, ['id' => 'player_id']);
  }
}
