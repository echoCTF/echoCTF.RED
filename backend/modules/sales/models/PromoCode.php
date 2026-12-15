<?php

namespace app\modules\sales\models;

use Yii;

/**
 * This is the model class for table "promo_code".
 *
 * The single use Stripe promotion code of one player of a campaign.
 *
 * @property int $id
 * @property int $campaign_id
 * @property int $player_id
 * @property string $code
 * @property string $stripe_promotion_code_id
 * @property string|null $redeemed_at Set by the Stripe webhook
 * @property string|null $redeemed_event Stripe checkout session or subscription that used the code
 * @property int|null $redeemed_player_id The player that paid with the code, set by the Stripe webhook
 * @property string|null $created_at
 */
class PromoCode extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'promo_code';
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getCampaign()
  {
    return $this->hasOne(PromoCampaign::class, ['id' => 'campaign_id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayer()
  {
    return $this->hasOne(\app\modules\frontend\models\Player::class, ['id' => 'player_id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getRedeemedPlayer()
  {
    return $this->hasOne(\app\modules\frontend\models\Player::class, ['id' => 'redeemed_player_id']);
  }

  /**
   * @return bool true when the code was used by another player than the one it was generated for
   */
  public function getPassedOn()
  {
    return $this->redeemed_player_id !== null && (int) $this->redeemed_player_id !== (int) $this->player_id;
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'campaign_id' => Yii::t('app', 'Campaign'),
      'player_id' => Yii::t('app', 'Player'),
      'code' => Yii::t('app', 'Code'),
      'stripe_promotion_code_id' => Yii::t('app', 'Stripe promotion code'),
      'redeemed_at' => Yii::t('app', 'Redeemed at'),
      'redeemed_event' => Yii::t('app', 'Stripe object'),
      'redeemed_player_id' => Yii::t('app', 'Redeemed by'),
      'created_at' => Yii::t('app', 'Created'),
    ];
  }
}
