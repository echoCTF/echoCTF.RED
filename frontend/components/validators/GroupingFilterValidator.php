<?php

namespace app\components\validators;

use yii\db\Query;
use yii\validators\Validator;

/**
 * Finds the grouping (player.academic) for a registration using the rows of
 * the grouping_filter table. The row with the lowest priority (then lowest id)
 * that matches wins. When nothing matches the grouping is 0.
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
    $model->{$this->groupingAttribute} = static::findGrouping(
      (string) $this->client_ip,
      (string) $model->{$this->emailAttribute},
      (string) $model->{$this->usernameAttribute}
    );
  }

  /**
   * @param string $ip
   * @param string $email
   * @param string $username
   * @return int the grouping of the first matching filter or 0
   */
  public static function findGrouping($ip, $email, $username)
  {
    $filters = (new Query())
      ->from('grouping_filter')
      ->orderBy(['priority' => SORT_ASC, 'id' => SORT_ASC])
      ->all();

    foreach ($filters as $filter) {
      if (static::matches($filter['filter'], $filter['value'], $ip, $email, $username)) {
        return (int) $filter['grouping'];
      }
    }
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
