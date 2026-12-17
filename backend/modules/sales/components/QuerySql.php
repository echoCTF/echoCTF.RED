<?php

namespace app\modules\sales\components;

/**
 * Checks the SQL of a saved query before it is stored. A saved query is a
 * single read-only SELECT, the page runs it in a read only transaction too.
 */
class QuerySql
{
  /**
   * @param string $sql the SQL typed by the admin
   * @return string the SQL without the closing `;`
   * @throws \InvalidArgumentException with the reason when the SQL is not accepted
   */
  public static function clean($sql)
  {
    $sql = trim((string) $sql);
    $sql = trim(preg_replace('/;\s*$/', '', $sql));
    if ($sql === '') {
      throw new \InvalidArgumentException('The query is empty.');
    }
    // leading `-- ` comment lines are allowed, for example `-- range 12 months`
    if (!preg_match('/^(?:\s*--[^\n]*\n)*\s*\(*\s*(select|with)\b/i', $sql)) {
      throw new \InvalidArgumentException('Only a SELECT query can be saved.');
    }
    // a `;` inside a quoted string is fine, anywhere else it starts a second statement
    $outside = preg_replace('~' . self::QUOTED . '~s', '', $sql);
    if (strpos($outside, ';') !== false) {
      throw new \InvalidArgumentException('Only one statement can be saved.');
    }
    if (preg_match('/\binto\s+(outfile|dumpfile)\b|\bload_file\s*\(/i', $outside)) {
      throw new \InvalidArgumentException('Writing to or reading files is not allowed.');
    }
    return $sql;
  }

  /** @var int months of the default date range when the query has no `-- range N months` line */
  const DEFAULT_MONTHS = 24;

  /** the comments, quoted strings and names, which never hold a placeholder or a statement end */
  const QUOTED = "--(?:[ \\t][^\\n]*)?(?=\\n|$)|#[^\\n]*|/\\*.*?\\*/|'(?:[^'\\\\]|\\\\.|'')*'|\"(?:[^\"\\\\]|\\\\.|\"\")*\"|`[^`]*`";

  /**
   * @param string $sql the SQL of a saved query
   * @return bool true when the SQL uses the placeholder :start or :end, the page then shows the date range
   */
  public static function hasRange($sql)
  {
    return count(static::placeholders($sql)) > 0;
  }

  /**
   * @param string $sql
   * @return string[] the placeholders (start, end) outside quotes
   */
  public static function placeholders($sql)
  {
    $found = [];
    preg_replace_callback('~(' . self::QUOTED . ')|(?<![:\w]):(start|end)\b~s', function ($m) use (&$found) {
      if (isset($m[2]) && $m[2] !== '') {
        $found[$m[2]] = true;
      }
      return $m[0];
    }, $sql);

    return array_keys($found);
  }

  /**
   * @param string $sql
   * @return int the months of the default range, from the line `-- range 12 months`, 24 without it
   */
  public static function months($sql)
  {
    if (preg_match('/^\s*--\s*range\s+(\d{1,3})\s+months?\s*$/mi', $sql, $m) && (int) $m[1] > 0) {
      return (int) $m[1];
    }

    return self::DEFAULT_MONTHS;
  }

  /**
   * @param string $sql
   * @return string[] start and end as Y-m-d, the complete calendar months before this month
   */
  public static function defaultRange($sql)
  {
    $end = new \DateTime('first day of this month 00:00:00');
    $start = (clone $end)->modify('-' . static::months($sql) . ' months');

    return [$start->format('Y-m-d'), $end->format('Y-m-d')];
  }

  /**
   * @param string $value
   * @return bool true for a real date written as Y-m-d
   */
  public static function validDate($value)
  {
    $d = \DateTime::createFromFormat('!Y-m-d', (string) $value);

    return $d !== false && $d->format('Y-m-d') === $value;
  }

  /**
   * Gives every :start and :end its own parameter, so the SQL runs with native and emulated prepared statements
   * @param string $sql the SQL of a saved query
   * @param string|null $start Y-m-d, the default range when null
   * @param string|null $end Y-m-d, exclusive, the default range when null
   * @return array the SQL and its parameters
   */
  public static function bind($sql, $start = null, $end = null)
  {
    $used = static::placeholders($sql);
    if (!$used) {
      return [$sql, []];
    }
    list($defaultStart, $defaultEnd) = static::defaultRange($sql);
    $values = ['start' => $start ?: $defaultStart, 'end' => $end ?: $defaultEnd];
    $params = [];
    $n = 0;
    $sql = preg_replace_callback('~(' . self::QUOTED . ')|(?<![:\w]):(start|end)\b~s', function ($m) use (&$params, &$n, $values) {
      if (!isset($m[2]) || $m[2] === '') {
        return $m[0];
      }
      $name = ':' . $m[2] . '_' . (++$n);
      $params[$name] = $values[$m[2]];
      return $name;
    }, $sql);

    return [$sql, $params];
  }
}
