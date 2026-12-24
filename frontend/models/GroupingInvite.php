<?php

namespace app\models;

use yii\db\Expression;
use yii\db\Query;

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
   * @return bool whether the end date of the limit of the grouping has passed
   */
  public function getLimitEnded()
  {
    $endsAt = (new Query())->select('ends_at')->from('grouping_limit')->where(['grouping' => $this->grouping_id])->scalar();
    return $endsAt !== false && $endsAt !== null && strtotime($endsAt) < time();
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
   * @return string the text for a visitor when the grouping takes no new players
   */
  public function getClosedMessage()
  {
    return \Yii::t('app', '{group} is full or expired, so you cannot join it.', ['group' => \yii\helpers\Html::encode($this->grouping->name)]);
  }

  /**
   * @return bool whether the grouping has a free seat and its limit has not ended
   */
  public function getHasSeat()
  {
    return $this->grouping !== null && !$this->limitEnded && ($this->grouping->seats === null || $this->grouping->seatsUsed < $this->grouping->seats);
  }
}
