<?php

namespace app\models;

use yii\db\Expression;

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

  public function getGrouping()
  {
    return $this->hasOne(Grouping::class, ['id' => 'grouping_id']);
  }

  /**
   * @param string|null $token
   * @return static|null the invite of the token, unless it is single use and used
   */
  public static function findUsable($token)
  {
    return is_string($token) && $token !== ''
      ? static::find()->where(['token' => $token])->andWhere(['or', ['single_use' => 0], ['uses' => 0]])->one()
      : null;
  }

  /**
   * Records that a player joined through the invite. A single use invite only
   * accepts the first player.
   *
   * @param int $playerId
   * @return bool
   */
  public function consume($playerId)
  {
    // one statement, so two players cannot both take a single use invite
    $taken = static::updateAllCounters(['uses' => 1], ['and', ['id' => $this->id], ['or', ['single_use' => 0], ['uses' => 0]]]);
    if ($taken !== 1) {
      return false;
    }
    static::getDb()->createCommand()->insert('grouping_invite_use', ['invite_id' => $this->id, 'player_id' => $playerId, 'used_at' => new Expression('NOW()')])->execute();
    return true;
  }

  /**
   * @return bool whether the grouping has a free seat
   */
  public function getHasSeat()
  {
    return $this->grouping !== null && ($this->grouping->seats === null || $this->grouping->seatsUsed < $this->grouping->seats);
  }
}
