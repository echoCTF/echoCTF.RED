<?php

namespace app\models;

use Yii;
use yii\base\UserException;
use yii\db\Expression;
use yii\db\Query;
use app\modules\subscription\models\Product;
use app\modules\team\models\Team;
use app\modules\team\models\TeamPlayer;

/**
 * This is the model class for table "grouping", for the groupings.
 *
 * The backend model of the same table creates and deletes them too.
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

  /** @var array filter type => product metadata key that enables it */
  const FILTER_KEYS = ['CIDR' => 'cidr_group_filter', 'EMAIL' => 'email_group_filter', 'USERNAME' => 'username_group_filter'];

  /** Player statuses that take a seat, the same as GroupingLimit */
  const SEAT_STATUSES = [8, 9, 10];

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping';
  }

  public function getProduct()
  {
    return $this->hasOne(Product::class, ['id' => 'product_id']);
  }

  /**
   * @param Product|null $product
   * @return bool whether a subscription of the product has its own grouping
   */
  public static function isOwnGrouping($product)
  {
    return $product !== null && intval($product->metadataObj->own_grouping ?? 0) === 1;
  }

  /**
   * Creates the grouping of the owner of an active subscription, moves the
   * owner in it and sets its player limit. An existing grouping and its limit
   * are not changed, so a renewal changes nothing. A product without `own_grouping`
   * deletes the grouping of the player.
   *
   * @param int $playerId
   * @param Product|null $product
   */
  public static function activate($playerId, $product)
  {
    if (!static::isOwnGrouping($product)) {
      static::deleteOwned($playerId);
      return;
    }
    // a deleted player keeps the subscription until the end of the period, without a group
    if ((new Query())->from('player')->where(['id' => $playerId, 'status' => 0])->exists()) {
      return;
    }
    $players = intval($product->metadataObj->players ?? 0);
    static::getDb()->transaction(function ($db) use ($playerId, $product, $players) {
      // a renewal changes nothing
      if (static::find()->where(['player_id' => $playerId])->exists()) {
        return;
      }
      $max = static::find()->max('id');
      // 0 is the public group
      $id = max(1, (int) $max + 1);
      $name = 'Group ' . $id;
      $grouping = new static(['id' => $id, 'player_id' => $playerId, 'product_id' => $product->id, 'name' => $name, 'long' => $name, 'short' => $name, 'icon' => '']);
      if (!$grouping->save(false)) {
        throw new UserException('Failed to create the grouping.');
      }
      $grouping->writeKeys();
      static::updateCount();
      static::movePlayer($playerId, $id);
      $now = new Expression('NOW()');
      $db->createCommand()->insert('grouping_limit', ['grouping' => $id, 'product_id' => $product->id, 'max_players' => $players, 'created_at' => $now, 'updated_at' => $now])->execute();
    });
  }

  /**
   * Deletes the community grouping of a player, if any
   * @param int $playerId
   */
  public static function deleteOwned($playerId)
  {
    if (($grouping = static::findOne(['player_id' => $playerId])) !== null) {
      $grouping->remove();
    }
  }

  /**
   * Deletes the grouping with its filters, limit, news, invites, filter
   * requests and sysconfig keys, and moves its players and teams to group 0.
   */
  public function remove()
  {
    static::getDb()->transaction(function ($db) {
      $db->createCommand()->update('player', ['academic' => 0], ['academic' => $this->id])->execute();
      $db->createCommand()->update('team', ['academic' => 0], ['academic' => $this->id])->execute();
      $db->createCommand()->delete('grouping_filter', ['grouping' => $this->id])->execute();
      $db->createCommand()->delete('grouping_limit', ['grouping' => $this->id])->execute();
      $db->createCommand()->delete('news', ['grouping' => $this->id])->execute();
      $db->createCommand()->delete('grouping_invite_use', ['invite_id' => (new Query())->select('id')->from('grouping_invite')->where(['grouping_id' => $this->id])])->execute();
      $db->createCommand()->delete('grouping_invite', ['grouping_id' => $this->id])->execute();
      $db->createCommand()->delete('grouping_filter_request', ['grouping_id' => $this->id])->execute();
      $db->createCommand()->delete('sysconfig', ['id' => array_map(function ($suffix) {
        return 'academic_' . $this->id . $suffix;
      }, array_keys(self::SYSCONFIG_KEYS))])->execute();
      $this->delete();
      static::updateCount();
    });
  }

  /**
   * Writes the sysconfig keys of the grouping, the triggers update memcache
   */
  public function writeKeys()
  {
    foreach (self::SYSCONFIG_KEYS as $suffix => $attribute) {
      static::getDb()->createCommand()->upsert('sysconfig', ['id' => 'academic_' . $this->id . $suffix, 'val' => (string) $this->$attribute])->execute();
    }
  }

  protected static function updateCount()
  {
    static::getDb()->createCommand()->upsert('sysconfig', ['id' => 'academic_grouping', 'val' => (string) static::find()->count()])->execute();
  }

  /**
   * Moves a player to a grouping. A player that changes grouping is removed
   * from the team of the old one, a team that the player owns is deleted.
   *
   * @param int $playerId
   * @param int $academic
   */
  public static function movePlayer($playerId, $academic)
  {
    foreach (Team::find()->where(['owner_id' => $playerId])->andWhere(['!=', 'academic', $academic])->all() as $team) {
      @unlink(Yii::getAlias(sprintf('@app/web/images/avatars/team/%s.png', $team->id)));
      $team->delete();
    }
    $membership = TeamPlayer::findOne(['player_id' => $playerId]);
    if ($membership !== null && $membership->team !== null && (int) $membership->team->academic !== (int) $academic) {
      $teamId = $membership->team_id;
      $membership->delete();
      static::getDb()->createCommand('CALL repopulate_team_stream(:tid)')->bindValue(':tid', $teamId)->execute();
    }
    // not a player save, that would run the hooks of the model
    static::getDb()->createCommand()->update('player', ['academic' => $academic], ['id' => $playerId])->execute();
  }

  /**
   * @return int the players of the grouping that take a seat, the owner included
   */
  public function getSeatsUsed()
  {
    return (int) (new Query())->from('player')->where(['academic' => $this->id, 'status' => self::SEAT_STATUSES])->count();
  }

  /**
   * @return int|null the player limit of the group, null when it has none
   */
  public function getSeats()
  {
    $seats = (new Query())->select('max_players')->from('grouping_limit')->where(['grouping' => $this->id])->scalar();
    return $seats === false || $seats === null ? null : (int) $seats;
  }

  public function getUnusedInvites()
  {
    return $this->hasMany(GroupingInvite::class, ['grouping_id' => 'id'])->andWhere(['single_use' => 1, 'uses' => 0])->orderBy(['id' => SORT_ASC]);
  }

  /**
   * Creates a single use invite. Unused invites do not take seats, but there can
   * be at most as many of them as the seats of the group.
   * @return bool
   */
  public function createInvite()
  {
    $mutex = new \yii\mutex\MysqlMutex(['db' => static::getDb()]);
    $lock = 'grouping_invite_' . (int) $this->id;
    if (!$mutex->acquire($lock, 5)) {
      return false;
    }
    try {
      $unused = (int) GroupingInvite::find()->where(['grouping_id' => $this->id, 'single_use' => 1, 'uses' => 0])->count();
      if ($this->seats !== null && $unused >= $this->seats) {
        return false;
      }
      return (new GroupingInvite([
        'grouping_id' => $this->id,
        'token' => Yii::$app->security->generateRandomString(32),
        'created_at' => new Expression('NOW()'),
      ]))->save(false);
    } finally {
      $mutex->release($lock);
    }
  }

  /**
   * @param string $type
   * @return bool whether the product of the grouping enables the filter type
   */
  public function filterEnabled($type)
  {
    $key = self::FILTER_KEYS[$type] ?? null;
    return $key !== null && $this->product !== null && intval($this->product->metadataObj->{$key} ?? 0) === 1;
  }

  /**
   * @return array filter type => the latest request of that type
   */
  public function getFilterRequests()
  {
    return (new Query())->from('grouping_filter_request')->where(['grouping_id' => $this->id])->orderBy(['id' => SORT_ASC])->indexBy('filter')->all();
  }

  /**
   * Asks for one filter of an enabled type. A type takes one value, it can be
   * asked again only after a rejection.
   *
   * @param string $type
   * @param string $value
   * @return string|null the error, null on success
   */
  public function requestFilter($type, $value)
  {
    $value = trim($value);
    if (!$this->filterEnabled($type)) {
      return Yii::t('app', 'This filter is not available.');
    }
    if (($this->filterRequests[$type]['status'] ?? 'rejected') !== 'rejected') {
      return Yii::t('app', 'You have already submitted a filter of this type.');
    }
    $patterns = [
      'CIDR' => '/^((25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(25[0-5]|2[0-4]\d|1?\d?\d)(\/([1-9]|[12]\d|3[0-2]))?$/',
      'EMAIL' => '/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i',
      'USERNAME' => '/^[a-z0-9]{1,32}$/i',
    ];
    if (strlen($value) > 100 || preg_match($patterns[$type], $value) !== 1) {
      return Yii::t('app', 'This value is not valid.');
    }
    static::getDb()->createCommand()->insert('grouping_filter_request', [
      'grouping_id' => $this->id,
      'filter' => $type,
      'value' => $value,
      'created_at' => new Expression('NOW()'),
    ])->execute();
    return null;
  }

  /**
   * Sends a name and short name for approval, only the changed ones become pending
   *
   * @param string $name
   * @param string $short
   * @return string|null the error, null on success
   */
  public function submitNames($name, $short)
  {
    $name = trim($name);
    $short = trim($short);
    if (preg_match('/^[A-Za-z]{3,32}$/', $name) !== 1) {
      return Yii::t('app', 'The name must be 3 to 32 letters, A to Z only.');
    }
    if (preg_match('/^[A-Za-z]{3,8}$/', $short) !== 1) {
      return Yii::t('app', 'The short name must be 3 to 8 letters, A to Z only.');
    }
    foreach (['name' => $name, 'short' => $short] as $column => $value) {
      $taken = static::find()->where(['!=', 'id', $this->id])->andWhere(
        ['or', ["LOWER([[$column]])" => strtolower($value)], ["LOWER([[pending_$column]])" => strtolower($value)]]
      )->exists();
      if ($taken) {
        return Yii::t('app', '{value} is already taken.', ['value' => $value]);
      }
    }
    $this->updateAttributes([
      'pending_name' => $name === $this->name ? null : $name,
      'pending_short' => $short === $this->short ? null : $short,
    ]);
    return null;
  }
}
