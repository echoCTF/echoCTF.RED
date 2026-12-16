<?php

namespace app\components\helpers;

/**
 * Writes the rows of the CSV downloads. A spreadsheet runs a text that starts
 * with = + - @ tab or CR as a formula, and several columns hold text that the
 * players write (username, full name, team name, comments), so such a text gets
 * a ' in front of it. Numbers are left as they are.
 */
class Csv
{
  /**
   * @param mixed $value one cell
   * @return mixed the cell, with a ' in front of a text that would run as a formula
   */
  public static function cell($value)
  {
    if (is_string($value) && !is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
      return "'" . $value;
    }
    return $value;
  }

  /**
   * fputcsv() with every cell of the row made safe
   * @param resource $handle
   * @param array $row
   * @return int|false the length of the written line
   */
  public static function put($handle, array $row)
  {
    return fputcsv($handle, array_map([static::class, 'cell'], $row));
  }
}
