<?php

namespace app\modules\frontend\models;

use Yii;
use app\modules\content\models\News;
use app\modules\settings\models\Sysconfig;

/**
 * This is the model class for table "grouping".
 *
 * `id` is the value of player.academic and team.academic, 0 is the public group.
 * The table populates the `academic_*` sysconfig keys: saving writes the keys
 * of the grouping, deleting removes them, and both set `academic_grouping` to
 * the number of groupings.
 *
 * Deleting moves its players and teams to group 0 and deletes its filters,
 * limit, news, invites and filter requests. Group 0 cannot be deleted.
 *
 * A community grouping has an owner (`player_id`), it is created when a
 * subscription of a product with the `own_grouping` metadata key is active and
 * deleted when the subscription ends.
 *
 * @property int $id
 * @property string $name
 * @property string $long
 * @property string $short
 * @property string $icon
 * @property int|null $player_id
 * @property string|null $product_id
 * @property string|null $pending_name
 * @property string|null $pending_short
 */
class Grouping extends \yii\db\ActiveRecord
{
  /** @var array sysconfig key suffix => attribute */
  const SYSCONFIG_KEYS = ['' => 'name', 'long' => 'long', 'short' => 'short', 'icon' => 'icon'];

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['name', 'long', 'short', 'icon'], 'trim'],
      [['name'], 'required'],
      [['long', 'short', 'icon'], 'default', 'value' => ''],
      [['name', 'long', 'short', 'icon'], 'string', 'max' => 255],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'name' => Yii::t('app', 'Name'),
      'long' => Yii::t('app', 'Long name'),
      'short' => Yii::t('app', 'Short name'),
      'icon' => Yii::t('app', 'Icon'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function transactions()
  {
    return [self::SCENARIO_DEFAULT => self::OP_ALL];
  }

  /**
   * @return array grouping id => short name, ordered by id
   */
  public static function shortNames()
  {
    return static::find()->select(['short', 'id'])->orderBy(['id' => SORT_ASC])->indexBy('id')->column();
  }

  /**
   * @return int[] the ids of the groupings, ordered
   */
  public static function ids()
  {
    return array_map('intval', static::find()->select('id')->orderBy(['id' => SORT_ASC])->column());
  }

  /**
   * @param int $id
   * @return int the id of the grouping after $id, the first one after the last
   */
  public static function nextId($id)
  {
    $ids = static::ids();
    foreach ($ids as $next) {
      if ($next > (int) $id) {
        return $next;
      }
    }
    return $ids[0] ?? 0;
  }

  /**
   * Inserts the groupings of the `academic_N` sysconfig keys that are not in
   * the table, keeping their id, and sets `academic_grouping` to the number of
   * groupings. An empty name is filled with the long name. Groupings already in
   * the table are not changed.
   *
   * @return int the number of groupings imported
   */
  public static function importFromSysconfig()
  {
    $keys = Sysconfig::find()->select(['val', 'id'])->where(['like', 'id', 'academic_'])->indexBy('id')->column();
    $rows = [];
    foreach ($keys as $key => $val) {
      if (preg_match('/^academic_(\d+)(long|short|icon)?$/', $key, $match)) {
        $rows[(int) $match[1]][self::SYSCONFIG_KEYS[$match[2] ?? '']] = (string) $val;
      }
    }
    $rows = array_diff_key($rows, array_flip(static::ids()));
    if ($rows === []) {
      return 0;
    }
    static::getDb()->transaction(function ($db) use ($rows) {
      foreach ($rows as $id => $attributes) {
        if (($attributes['name'] ?? '') === '') {
          $attributes['name'] = $attributes['long'] ?? '';
        }
        $db->createCommand()->insert(static::tableName(), ['id' => $id] + $attributes)->execute();
      }
      (new static())->updateCount();
    });
    return count($rows);
  }

  /**
   * {@inheritdoc}
   */
  public function beforeSave($insert)
  {
    if ($insert) {
      $max = static::find()->max('id');
      $this->id = $max === null ? 0 : (int) $max + 1;
      // 0 is the public group, never the grouping of a player
      if ($this->player_id !== null) {
        $this->id = max(1, $this->id);
      }
    }
    return parent::beforeSave($insert);
  }

  /**
   * {@inheritdoc}
   */
  public function afterSave($insert, $changedAttributes)
  {
    parent::afterSave($insert, $changedAttributes);
    foreach (self::SYSCONFIG_KEYS as $suffix => $attribute) {
      Yii::$app->sys->{'academic_' . $this->id . $suffix} = (string) $this->$attribute;
    }
    $this->updateCount();
  }

  /**
   * {@inheritdoc}
   */
  public function beforeDelete()
  {
    if ((int) $this->id === 0) {
      return false;
    }
    return parent::beforeDelete();
  }

  /**
   * {@inheritdoc}
   */
  public function afterDelete()
  {
    parent::afterDelete();
    $db = static::getDb();
    // bulk updates, a player save would remove team members
    $db->createCommand()->update('player', ['academic' => 0], ['academic' => $this->id])->execute();
    $db->createCommand()->update('team', ['academic' => 0], ['academic' => $this->id])->execute();
    GroupingFilter::deleteAll(['grouping' => $this->id]);
    GroupingLimit::deleteAll(['grouping' => $this->id]);
    News::deleteAll(['grouping' => $this->id]);
    foreach (GroupingInvite::findAll(['grouping_id' => $this->id]) as $invite) {
      $invite->delete();
    }
    GroupingFilterRequest::deleteAll(['grouping_id' => $this->id]);
    Sysconfig::deleteAll(['id' => array_map(function ($suffix) {
      return 'academic_' . $this->id . $suffix;
    }, array_keys(self::SYSCONFIG_KEYS))]);
    $this->updateCount();
  }

  public function getOwner()
  {
    return $this->hasOne(Player::class, ['id' => 'player_id']);
  }

  /**
   * Publishes the pending names of the owner
   * @return bool
   */
  public function approveNames()
  {
    if ($this->pending_name !== null) {
      $this->name = $this->long = $this->pending_name;
    }
    if ($this->pending_short !== null) {
      $this->short = $this->pending_short;
    }
    $this->pending_name = $this->pending_short = null;
    return $this->save();
  }

  /**
   * @param \app\modules\sales\models\Product|null $product
   * @return bool whether a subscription of the product has its own grouping
   */
  public static function isOwnGrouping($product)
  {
    $metadata = $product === null ? null : json_decode((string) $product->metadata);
    return intval($metadata->own_grouping ?? 0) === 1;
  }

  /**
   * Creates the grouping of the owner of an active subscription, moves the
   * owner in it and sets its player limit. An existing grouping and its limit
   * are not changed, so a renewal changes nothing. A product without `own_grouping`
   * deletes the grouping of the player.
   *
   * @param int $playerId
   * @param \app\modules\sales\models\Product|null $product
   */
  public static function activate($playerId, $product)
  {
    if (!static::isOwnGrouping($product)) {
      static::deleteOwned($playerId);
      return;
    }
    // a deleted player keeps the subscription until the end of the period, without a group
    if ((new \yii\db\Query())->from('player')->where(['id' => $playerId, 'status' => 0])->exists()) {
      return;
    }
    $players = intval(json_decode($product->metadata)->players ?? 0);
    static::getDb()->transaction(function ($db) use ($playerId, $product, $players) {
      // a renewal changes nothing
      if (static::find()->where(['player_id' => $playerId])->exists()) {
        return;
      }
      $grouping = new static(['player_id' => $playerId, 'name' => 'Group']);
      $grouping->product_id = $product->id;
      if (!$grouping->save(false)) {
        throw new \yii\base\UserException('Failed to create the grouping.');
      }
      // the name carries the id, which is assigned on insert
      $grouping->name = $grouping->long = $grouping->short = 'Group ' . $grouping->id;
      $grouping->icon = '';
      $grouping->save(false);
      static::leaveTeam($playerId, $grouping->id);
      $db->createCommand()->update('player', ['academic' => $grouping->id], ['id' => $playerId])->execute();
      $now = new \yii\db\Expression('NOW()');
      $db->createCommand()->insert('grouping_limit', ['grouping' => $grouping->id, 'product_id' => $product->id, 'max_players' => $players, 'created_at' => $now, 'updated_at' => $now])->execute();
    });
  }

  /**
   * Deletes the community grouping of a player, if any
   * @param int $playerId
   */
  public static function deleteOwned($playerId)
  {
    if (($grouping = static::findOne(['player_id' => $playerId])) !== null) {
      $grouping->delete();
    }
  }

  /**
   * Removes a player that changes to another grouping from the team of the old
   * one. A team that the player owns is deleted.
   *
   * @param int $playerId
   * @param int $academic the new grouping
   */
  public static function leaveTeam($playerId, $academic)
  {
    foreach (Team::find()->where(['owner_id' => $playerId])->andWhere(['!=', 'academic', $academic])->all() as $team) {
      $team->delete();
    }
    $membership = TeamPlayer::findOne(['player_id' => $playerId]);
    if ($membership !== null && $membership->team !== null && (int) $membership->team->academic !== (int) $academic) {
      $teamId = $membership->team_id;
      $membership->delete();
      static::getDb()->createCommand('CALL repopulate_team_stream(:tid)')->bindValue(':tid', $teamId)->execute();
    }
  }

  /**
   * Sets the `academic_grouping` sysconfig key to the number of groupings
   */
  protected function updateCount()
  {
    Yii::$app->sys->academic_grouping = (string) static::find()->count();
  }

  /**
   * Options of a grid dropdown filter.
   * @param \yii\db\ActiveQuery $query the records of the grid
   * @param string $column their grouping column
   * @return array "id: name" of the groupings present, indexed by id
   */
  public static function filterOptions($query, $column)
  {
    $ids = $query->select($column)->distinct()->orderBy([$column => SORT_ASC])->column();
    $names = static::find()->select(['name', 'id'])->where(['id' => $ids])->indexBy('id')->column();
    $options = [];
    foreach ($ids as $id) {
      $options[$id] = isset($names[$id]) ? $id . ': ' . $names[$id] : $id;
    }
    return $options;
  }
}
