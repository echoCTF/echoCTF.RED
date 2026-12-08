<?php

namespace app\modules\activity\models;

use Yii;

/**
 * This is the model class for table "player_bandwidth_exclusion".
 *
 * A row means the bandwidth of the player is not recorded by VPN_BANDWIDTH_LOG.
 * There is no foreign key, the row is removed by the tad_player trigger.
 *
 * @property int $player_id
 * @property string $created_at
 */
class PlayerBandwidthExclusion extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'player_bandwidth_exclusion';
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
      [['created_at'], 'safe'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'player_id' => Yii::t('app', 'Player ID'),
      'created_at' => Yii::t('app', 'Created At'),
    ];
  }
}
