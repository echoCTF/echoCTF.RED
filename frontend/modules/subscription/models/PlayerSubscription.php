<?php

namespace app\modules\subscription\models;

use app\models\Grouping;
use Yii;
use \app\models\Player;
use \app\models\PlayerSpin;
use \app\modules\network\models\NetworkPlayer;
use app\models\Notification;
use yii\base\UserException;

/**
 * This is the model class for table "player_subscription".
 *
 * @property int $player_id
 * @property string|null $subscription_id
 * @property string|null $session_id
 * @property string|null $price_id
 * @property boolean|null $active
 * @property datetime|null $starting
 * @property datetime|null $ending
 * @property datetime|null $created_at
 * @property datetime|null $update_at
 */
class PlayerSubscription extends \yii\db\ActiveRecord
{
  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'player_subscription';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['subscription_id', 'session_id', 'price_id'], 'string'],
      [['player_id'], 'integer'],
      [['active'], 'boolean'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'player_id' => Yii::t('app', 'Player ID'),
      'subscription_id' => Yii::t('app', 'Stripe subscriptionId'),
      'session_id' => Yii::t('app', 'Stripe sessionId'),
      'price_id' => Yii::t('app', 'Stripe priceId'),
      'active' => Yii::t('app', 'Active'),
    ];
  }

  public function getPlayer()
  {
    return $this->hasOne(Player::class, ['id' => 'player_id']);
  }

  /**
   * Gets query for [[Product]].
   *
   * @return \yii\db\ActiveQuery|ProductQuery
   */
  public function getProduct()
  {
    return $this->hasOne(Product::class, ['id' => 'product_id'])->via('price');
  }

  /**
   * Gets query for [[Price]].
   *
   * @return \yii\db\ActiveQuery|PriceQuery
   */
  public function getPrice()
  {
    return $this->hasOne(Price::class, ['id' => 'price_id']);
  }


  public function cancel($keepApiToken = false)
  {
    if ($this->product !== null) {
      $metadata = json_decode($this->product->metadata);
      // Only take back instances and spins when the stored subscription is
      // still active, so that calling cancel() more than once is harmless
      $wasActive = intval($this->getOldAttribute('active')) === 1;
      if ($wasActive) {
        PlayerSpin::adjustMaxInstances($this->player_id, -$this->maxInstancesBonus);
      }
      if (isset($metadata->network_ids)) {
        NetworkPlayer::deleteAll([
          'and',
          ['player_id' => $this->player_id],
          ['in', 'network_id', explode(',', $metadata->network_ids)]
        ]);
      }
      if ($wasActive && isset($metadata->spins) && intval($metadata->spins) > 0) {
        // Subtract instead of reset, so spins added by other purchases stay
        $this->player->profile->spins->updateAttributes(['perday' => new \yii\db\Expression('GREATEST(:base, perday - :spins)', [':base' => intval(\Yii::$app->sys->spins_per_day), ':spins' => intval($metadata->spins)]), 'counter' => 0]);
      }

      if (!$keepApiToken) {
        $this->revokeApiToken();
      }
    }
  }

  /**
   * Remove the badges this subscription gives. Called only when the subscription
   * ends, not from cancel(), because cancel() also runs on every renewal and
   * give() would add the badge again and write a new stream entry each time.
   */
  public function removeBadges()
  {
    if ($this->product === null) {
      return;
    }
    $metadata = json_decode($this->product->metadata);
    if (isset($metadata->badge_ids)) {
      \Yii::$app->db->createCommand()->delete('player_badge', ['and', ['player_id' => $this->player_id], ['in', 'badge_id', explode(',', $metadata->badge_ids)]])->execute();
    }
  }

  public function revokeApiToken()
  {
    if ($this->product === null) {
      return;
    }
    $metadata = json_decode($this->product->metadata);
    if (isset($metadata->api_bearer_enable) && boolval($metadata->api_bearer_enable) === true && \Yii::$app->sys->api_bearer_enable === true && \Yii::$app->sys->subscriptions_feature_api === true && $this->player->apiToken !== null) {
      $this->player->apiToken->delete();
    }
  }

  public function give()
  {
    // Only give perks to active subscriptions
    if (intval($this->active) !== 1)
      return;
    Grouping::activate($this->player_id, $this->product);
    $metadata = json_decode($this->product->metadata);
    if (intval($this->active) === 1) {
      PlayerSpin::adjustMaxInstances($this->player_id, $this->maxInstancesBonus);
    }
    if (isset($metadata->spins) && intval($metadata->spins) > 0) {
      // Add instead of replace, so spins added by other purchases stay
      $this->player->profile->spins->updateAttributes(['perday' => new \yii\db\Expression('perday + :spins', [':spins' => intval($metadata->spins)]), 'counter' => 0]);
    } else {
      $this->player->profile->spins->updateAttributes(['counter' => 0]);
    }

    if (isset($metadata->badge_ids)) {
      $badge_ids = explode(',', $metadata->badge_ids);
      foreach ($badge_ids as $bid) {
        \Yii::$app->db->createCommand('INSERT IGNORE INTO player_badge (player_id,badge_id) VALUES (:player_id,:badge_id)')
          ->bindValue(':player_id', $this->player_id)
          ->bindValue(':badge_id', $bid)
          ->execute();
      }
    }

    if (isset($metadata->network_ids)) {
      foreach (explode(',', $metadata->network_ids) as $val) {
        if (NetworkPlayer::findOne(['network_id' => $val, 'player_id' => $this->player_id]) === null) {
          $np = new NetworkPlayer;
          $np->player_id = $this->player_id;
          $np->network_id = $val;
          $np->created_at = new \yii\db\Expression('NOW()');
          $np->updated_at = new \yii\db\Expression('NOW()');
          $np->save();
        }
      }
    }

    if (isset($metadata->team_subscription)) {
    }

    if (isset($metadata->api_bearer_enable) && boolval($metadata->api_bearer_enable) === true && \Yii::$app->sys->api_bearer_enable === true && \Yii::$app->sys->subscriptions_feature_api === true) {
      if ($this->player->apiToken === null) {
        $pt = new \app\models\PlayerToken();
        $pt->player_id = $this->player_id;
        $pt->type = 'API';
        $pt->description = 'generated by subscription';
        if (!$pt->validate('token') || !$pt->save()) {
          throw new UserException(\Yii::t('app', 'Failed to generate API token'));
        }
      }
    }
  }

  /**
   * Number of target instances the product of this subscription adds to the
   * player (`max_target_instances` product metadata key).
   * @return int
   */
  public function getMaxInstancesBonus(): int
  {
    if ($this->product === null) {
      return 0;
    }
    $metadata = json_decode($this->product->metadata);
    if (is_object($metadata) && isset($metadata->max_target_instances)) {
      return max(0, intval($metadata->max_target_instances));
    }
    return 0;
  }

  public function beforeSave($insert)
  {
    $curr = self::findOne($this->player_id);
    if ($this->isNewRecord || ($curr->active != $this->active && $this->active == 1)) {
      if (($p = Player::findOne($this->player_id)) !== null)
        $p->notify('info', \Yii::t('app', 'Your subscription has been activated'), \Yii::t('app', 'Your subscription has been activated'));
    }

    return parent::beforeSave($insert);
  }


  public function addHistory()
  {
    return Yii::$app->db->createCommand()->insert('player_payment_history', [
      'player_id' => $this->player_id,
      'product_id' => $this->product->id,
      'price_id' => $this->price_id,
      'amount' => $this->price->unit_amount,
      'metadata' => json_encode($this->price->metadata),
      'created_at' => new \yii\db\Expression('NOW()'),
    ])->execute();
  }
  /**
   * {@inheritdoc}
   * @return PlayerSubscriptionQuery the active query used by this AR class.
   */
  public static function find()
  {
    return new PlayerSubscriptionQuery(get_called_class());
  }
}
