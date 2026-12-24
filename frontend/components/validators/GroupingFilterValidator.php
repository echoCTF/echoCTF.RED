<?php

namespace app\components\validators;

use yii\db\Query;
use yii\validators\Validator;

/**
 * Finds the grouping (player.academic) for a registration using the rows of
 * the grouping_filter table. Rows of groupings without an owner come first, then
 * the row with the lowest priority (then lowest id)
 * that matches wins. When nothing matches the grouping is 0. A matching grouping
 * that has a full row in grouping_limit also gives 0, see applyLimit().
 *
 * It never adds errors. It writes the result into $groupingAttribute of the model.
 *
 * Filters:
 * 1. CIDR: IPv4 address or IPv4/prefix, matched against the client IP.
 * 2. EMAIL: full regexp (delimiters and flags included) matched against the email.
 * 3. USERNAME: full regexp (delimiters and flags included) matched against the username.
 *
 * Usage in a form (the attribute it is attached to is only the trigger):
 *
 *   ['username', '\app\components\validators\GroupingFilterValidator', 'client_ip' => $ip],
 */
class GroupingFilterValidator extends Validator
{
  /**
   * @var string|null IPv4 address of the client
   */
  public $client_ip;

  /**
   * @var string model attribute holding the email
   */
  public $emailAttribute = 'email';

  /**
   * @var string model attribute holding the username
   */
  public $usernameAttribute = 'username';

  /**
   * Returned by findGrouping() when the grouping is closed and its limit is strict
   */
  const CLOSED = -1;

  /**
   * @var string model attribute that receives the grouping
   */
  public $groupingAttribute = 'grouping';

  /**
   * {@inheritdoc}
   */
  public $skipOnEmpty = false;

  /**
   * {@inheritdoc}
   */
  public function validateAttribute($model, $attribute)
  {
    $diverted = false;
    $message = null;
    $closedGrouping = null;
    $matchedBy = null;
    $grouping = static::findGrouping(
      (string) $this->client_ip,
      (string) $model->{$this->emailAttribute},
      (string) $model->{$this->usernameAttribute},
      $diverted,
      $message,
      $closedGrouping,
      $matchedBy
    );
    if (property_exists($model, 'groupingFull')) {
      $model->groupingFull = $closedGrouping;
    }
    if (property_exists($model, 'groupingClosed')) {
      $model->groupingClosed = $diverted;
    }
    if (property_exists($model, 'groupingMessage')) {
      $model->groupingMessage = $message;
    }
    if (property_exists($model, 'groupingMatchedBy')) {
      $model->groupingMatchedBy = $grouping > 0 ? $matchedBy : null;
    }
    if ($grouping === static::CLOSED) {
      $model->{$this->groupingAttribute} = 0;
      $this->addError($model, $attribute, $message !== null ? $message : \Yii::t('app', 'Registration is closed for your group, there are no seats left. Please contact your group administrator.'));
      return;
    }
    $model->{$this->groupingAttribute} = $grouping;
  }

  /**
   * @param string $ip
   * @param string $email
   * @param string $username
   * @param bool $diverted set to true when the filter matched a closed grouping that is not strict
   * @param string|null $message set to the message of the limit when the grouping is closed and the limit has one
   * @param int|null $closedGrouping set to the grouping that matched and is closed, whether the limit is strict or not
   * @param string|null $matchedBy set to the type (CIDR, EMAIL, USERNAME) of the filter that matched
   * @return int the grouping of the first matching filter, 0 when none matches
   *             or the grouping is closed, or CLOSED when it is closed and its limit is strict
   */
  public static function findGrouping($ip, $email, $username, &$diverted = false, &$message = null, &$closedGrouping = null, &$matchedBy = null)
  {
    // the filters of admin groupings first, then those of the groupings with an owner
    $filters = (new Query())
      ->select('f.*')
      ->from(['f' => 'grouping_filter'])
      ->leftJoin(['g' => 'grouping'], 'g.id = f.grouping')
      ->orderBy([new \yii\db\Expression('g.player_id IS NOT NULL'), 'f.priority' => SORT_ASC, 'f.id' => SORT_ASC])
      ->all();

    foreach ($filters as $filter) {
      if (static::matches($filter['filter'], $filter['value'], $ip, $email, $username)) {
        $matchedBy = $filter['filter'];
        return static::applyLimit((int) $filter['grouping'], $diverted, $message, $closedGrouping);
      }
    }
    return 0;
  }

  /**
   * The grouping, or when its row in grouping_limit is closed (the player
   * count reached max_players) 0, or CLOSED when the limit is strict. After ends_at
   * the grouping takes no new players and the result is 0. The players that count are the active ones and the ones
   * that did not verify their email yet.
   *
   * @param int $grouping
   * @param bool $diverted set to true when the player is sent to grouping 0 because the grouping is closed
   * @param string|null $message set to the message of the limit when the grouping is closed and the limit has one
   * @param int|null $closedGrouping set to the grouping when it is closed
   * @return int
   */
  public static function applyLimit($grouping, &$diverted = false, &$message = null, &$closedGrouping = null)
  {
    $limit = (new Query())->from('grouping_limit')->where(['grouping' => $grouping])->one();
    if ($limit === false) {
      return $grouping;
    }
    // no new players after the end date of the limit
    if ($limit['ends_at'] !== null && strtotime($limit['ends_at']) < time()) {
      $closedGrouping = (int) $grouping;
      $message = \Yii::t('app', 'Your group no longer accepts new players, so you joined the public platform instead. Please contact your group administrator.');
      $diverted = true;
      return 0;
    }
    $players = (new Query())->from('player')->where(['academic' => $grouping, 'status' => [8, 9, 10]])->count();
    if ($players < (int) $limit['max_players']) {
      return $grouping;
    }
    $closedGrouping = (int) $grouping;
    if (isset($limit['message']) && trim($limit['message']) !== '') {
      $message = $limit['message'];
    }
    if ($limit['strict']) {
      return static::CLOSED;
    }
    $diverted = true;
    return 0;
  }

  /**
   * @return bool whether the filter value matches the relevant subject
   */
  public static function matches($type, $value, $ip, $email, $username)
  {
    switch ($type) {
      case 'CIDR':
        return static::matchesCidr($ip, $value);
      case 'EMAIL':
        return @preg_match($value, $email) === 1;
      case 'USERNAME':
        return @preg_match($value, $username) === 1;
    }
    return false;
  }

  /**
   * IPv4 only. A value without prefix is treated as /32.
   *
   * @return bool
   */
  public static function matchesCidr($ip, $cidr)
  {
    $ipLong = ip2long($ip);
    if ($ipLong === false) {
      return false;
    }
    $parts = explode('/', trim($cidr), 2);
    $netLong = ip2long($parts[0]);
    if ($netLong === false) {
      return false;
    }
    $prefix = isset($parts[1]) ? $parts[1] : '32';
    if (!ctype_digit($prefix) || (int) $prefix > 32) {
      return false;
    }
    $prefix = (int) $prefix;
    $mask = $prefix === 0 ? 0 : ((~((1 << (32 - $prefix)) - 1)) & 0xFFFFFFFF);
    return ($ipLong & $mask) === ($netLong & $mask);
  }
}
