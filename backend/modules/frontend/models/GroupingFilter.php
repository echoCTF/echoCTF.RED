<?php

namespace app\modules\frontend\models;

use Yii;
use yii\db\Expression;

/**
 * This is the model class for table "grouping_filter".
 *
 * A filter maps a pattern to a grouping (player.academic) on signup.
 * The filter with the lowest priority (then lowest id) that matches wins.
 *
 * @property int $id
 * @property string $name
 * @property string $filter One of CIDR, EMAIL, USERNAME
 * @property string $value IPv4 CIDR for CIDR, full regexp (delimiters and flags) for EMAIL and USERNAME
 * @property int $grouping
 * @property int $priority
 */
class GroupingFilter extends \yii\db\ActiveRecord
{
  const FILTER_CIDR = 'CIDR';
  const FILTER_EMAIL = 'EMAIL';
  const FILTER_USERNAME = 'USERNAME';
  const VALUE_MAX_LENGTH = 255;

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping_filter';
  }

  /**
   * @return array filter types indexed by their value
   */
  public static function filterTypes()
  {
    return [
      self::FILTER_CIDR => self::FILTER_CIDR,
      self::FILTER_EMAIL => self::FILTER_EMAIL,
      self::FILTER_USERNAME => self::FILTER_USERNAME,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['name', 'value'], 'trim'],
      [['name', 'filter', 'value', 'grouping'], 'required'],
      [['name'], 'string', 'max' => 255],
      [['filter'], 'in', 'range' => array_keys(self::filterTypes())],
      [['value'], 'string', 'max' => self::VALUE_MAX_LENGTH],
      [['grouping'], 'integer', 'min' => 0, 'max' => 32767],
      [['priority'], 'integer'],
      [['priority'], 'default', 'value' => 0],
    ];
  }

  /**
   * IPv4 only. A value without prefix is treated as /32.
   *
   * @param string $cidr
   * @return int[]|null [network, mask] as unsigned integers, null when invalid
   */
  public static function cidrRange($cidr)
  {
    $parts = explode('/', trim($cidr), 2);
    if (filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
      return null;
    }
    $prefix = isset($parts[1]) ? $parts[1] : '32';
    if (!ctype_digit($prefix) || (int) $prefix > 32) {
      return null;
    }
    $prefix = (int) $prefix;
    $mask = $prefix === 0 ? 0 : ((~((1 << (32 - $prefix)) - 1)) & 0xFFFFFFFF);
    return [ip2long($parts[0]) & $mask, $mask];
  }

  /**
   * Runs the filter on the players that are not under the grouping already.
   * CIDR is matched against player_last.signup_ip, signin_ip and vpn_remote_address, EMAIL against player.email
   * and USERNAME against player.username.
   *
   * @return int[] ids of the matching players
   */
  public function matchingPlayerIds()
  {
    $query = (new \yii\db\Query())->select(['player.id'])->from('player')
      ->where(new Expression('NOT (player.academic <=> :grouping)', [':grouping' => (int) $this->grouping]));
    switch ($this->filter) {
      case self::FILTER_CIDR:
        $range = self::cidrRange($this->value);
        if ($range === null) {
          return [];
        }
        return array_map('intval', $query
          ->innerJoin('player_last', 'player_last.id=player.id')
          ->andWhere([
            'or',
            new Expression('(player_last.signup_ip & :mask) = :network', [':mask' => $range[1], ':network' => $range[0]]),
            new Expression('(player_last.signin_ip & :mask) = :network', [':mask' => $range[1], ':network' => $range[0]]),
            new Expression('(player_last.vpn_remote_address & :mask) = :network', [':mask' => $range[1], ':network' => $range[0]]),
          ])
          ->column());
      case self::FILTER_EMAIL:
        $column = 'email';
        break;
      case self::FILTER_USERNAME:
        $column = 'username';
        break;
      default:
        return [];
    }
    $ids = [];
    foreach ($query->select(['player.id', 'player.' . $column . ' AS subject'])->each(1000) as $row) {
      if (@preg_match($this->value, (string) $row['subject']) === 1) {
        $ids[] = (int) $row['id'];
      }
    }
    return $ids;
  }

  /**
   * Moves the matching players, that are not under the grouping already, to the grouping.
   *
   * @return int number of players moved
   */
  public function applyToPlayers()
  {
    $moved = 0;
    foreach ($this->matchingPlayerIds() as $id) {
      $player = Player::findOne($id);
      if ($player === null) {
        continue;
      }
      $player->academic = (int) $this->grouping;
      if ($player->save(false, ['academic'])) {
        $moved++;
      }
    }
    return $moved;
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'name' => Yii::t('app', 'Name'),
      'filter' => Yii::t('app', 'Filter Type'),
      'value' => Yii::t('app', 'Value'),
      'grouping' => Yii::t('app', 'Grouping'),
      'priority' => Yii::t('app', 'Priority'),
    ];
  }
}
