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
    if (!preg_match('/^\(*\s*(select|with)\b/i', $sql)) {
      throw new \InvalidArgumentException('Only a SELECT query can be saved.');
    }
    // a `;` inside a quoted string is fine, anywhere else it starts a second statement
    $outside = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'|\"(?:[^\"\\\\]|\\\\.|\"\")*\"|`[^`]*`/s", '', $sql);
    if (strpos($outside, ';') !== false) {
      throw new \InvalidArgumentException('Only one statement can be saved.');
    }
    if (preg_match('/\binto\s+(outfile|dumpfile)\b|\bload_file\s*\(/i', $outside)) {
      throw new \InvalidArgumentException('Writing to or reading files is not allowed.');
    }
    return $sql;
  }
}
