<?php

namespace app\modules\sales\components;

use yii\helpers\Html;

/**
 * Draws the rows of a saved query as an inline SVG chart, no JavaScript and no library.
 *
 * The label column is the first column with text values that are all different.
 * Columns of whole numbers or decimals are the values, except `id`, `*_id`, `*_active` and `difficulty`, which are
 * keys and flags. When the labels are months (2026-01) every value column is a line: counts on one chart and
 * percentages (a name part `percent`, `percentage`, `pct`, `ratio` or `rate`, such as `growth_percent`) on a second chart, so the two scales never share an axis.
 * Otherwise the chart is a bar chart of one value column. A query whose rows cannot be drawn this way gets no chart.
 */
class QueryChart
{
  /** @var int most lines of the page, one color each */
  const MAX_SERIES = 8;
  /** @var int most bars of a bar chart */
  const MAX_BARS = 30;

  const WIDTH = 900;

  /**
   * @param array $rows the rows of a query
   * @return string[]|null the name of the label column and the names of the value columns, null when the rows cannot be drawn
   */
  public static function columns(array $rows)
  {
    if (count($rows) < 2) {
      return null;
    }
    $label = null;
    $values = [];
    foreach (array_keys($rows[0]) as $name) {
      $column = array_column($rows, $name);
      $numeric = true;
      foreach ($column as $value) {
        if ($value === null || !is_numeric($value)) {
          $numeric = false;
          break;
        }
      }
      if ($numeric) {
        if (!preg_match('/(^|_)id$|_active$|^difficulty$/i', $name)) {
          $values[] = $name;
        }
      } elseif ($label === null && count(array_unique($column)) === count($column)) {
        $label = $name;
      }
    }

    return ($label === null || !$values) ? null : ['label' => $label, 'values' => $values];
  }

  /**
   * @param string $name a column name
   * @return bool true for a percentage or a ratio
   */
  public static function isPercent($name)
  {
    return (bool) preg_match('/(^|_)(percent|percentage|pct|ratio|rate)(_|$)/i', $name);
  }

  /**
   * @param array $rows the rows of a query
   * @param string|null $y the value column of a bar chart, the column with the largest total when null or unknown
   * @return array the charts, each with `type` (line or bar), `svg`, `series` (column => color number) and
   * `omitted` (the value columns not drawn), empty when the rows cannot be drawn
   */
  public static function charts(array $rows, $y = null)
  {
    $columns = static::columns($rows);
    if ($columns === null) {
      return [];
    }
    $months = true;
    foreach (array_column($rows, $columns['label']) as $label) {
      $months = $months && preg_match('/^\d{4}-\d{2}$/', $label);
    }
    if (!$months) {
      if ($y === null || !in_array($y, $columns['values'], true)) {
        $y = static::defaultColumn($rows, $columns['values']);
      }
      return [[
        'type' => 'bar',
        'svg' => static::bars(array_slice($rows, 0, self::MAX_BARS), $columns['label'], $y),
        'series' => [$y => 1],
        'omitted' => [],
      ]];
    }
    // every column keeps its own color on both charts, the colors after the 8th are not drawn
    $drawn = array_slice($columns['values'], 0, self::MAX_SERIES);
    $omitted = array_slice($columns['values'], self::MAX_SERIES);
    $groups = [[], []];
    foreach ($drawn as $n => $name) {
      $groups[static::isPercent($name) ? 1 : 0][$name] = $n + 1;
    }
    $charts = [];
    foreach ($groups as $series) {
      if ($series) {
        $charts[] = ['type' => 'line', 'svg' => static::line($rows, $columns['label'], $series), 'series' => $series, 'omitted' => []];
      }
    }
    $charts[count($charts) - 1]['omitted'] = $omitted;

    return $charts;
  }

  /**
   * @param array $rows
   * @param string[] $values the value columns
   * @return string the value column with the largest total, a flag column such as `active` has a small one
   */
  public static function defaultColumn(array $rows, array $values)
  {
    $best = $values[0];
    $bestSum = null;
    foreach ($values as $name) {
      $sum = array_sum(array_map('floatval', array_column($rows, $name)));
      if ($bestSum === null || $sum > $bestSum) {
        $best = $name;
        $bestSum = $sum;
      }
    }

    return $best;
  }

  /**
   * @param float $min the smallest value
   * @param float $max the largest value
   * @return array the bottom and the top of the axis and the step of the grid lines, zero is always on the axis
   */
  protected static function scale($min, $max)
  {
    $min = min(0, $min);
    $max = max(0, $max);
    if ($max - $min <= 0) {
      return [0, 1, 0.25];
    }
    $raw = ($max - $min) / 4;
    $pow = pow(10, floor(log10($raw)));
    $step = 10 * $pow;
    foreach ([1, 2, 2.5, 5, 10] as $m) {
      if ($raw <= $m * $pow) {
        $step = $m * $pow;
        break;
      }
    }

    return [$step * floor($min / $step), $step * ceil($max / $step), $step];
  }

  /**
   * @param float $n
   * @return string the number for an axis or a tooltip
   */
  protected static function num($n)
  {
    $n = (float) $n;
    // 3 significant digits for small numbers, 2 decimals at most from 1 up
    $decimals = $n == 0 ? 0 : (int) max(0, min(8, 2 - floor(log10(abs($n)))));
    $text = number_format($n, $decimals, '.', ',');

    return strpos($text, '.') === false ? $text : rtrim(rtrim($text, '0'), '.');
  }

  /**
   * @return string the SVG of a line chart, one line for each value column
   */
  protected static function line(array $rows, $labelColumn, array $series)
  {
    // column => color number
    $colors = $series;
    $series = array_keys($series);
    $w = self::WIDTH;
    $h = 320;
    $left = 64;
    $right = 32;
    $top = 14;
    $bottom = 38;
    $count = count($rows);
    $all = [];
    foreach ($series as $name) {
      $all = array_merge($all, array_map('floatval', array_column($rows, $name)));
    }
    list($low, $high, $step) = static::scale(min($all), max($all));
    $x = function ($i) use ($left, $right, $w, $count) {
      return $left + ($w - $left - $right) * $i / ($count - 1);
    };
    $yy = function ($v) use ($top, $bottom, $h, $low, $high) {
      return $top + ($h - $top - $bottom) * ($high - $v) / ($high - $low);
    };
    $svg = '<svg class="query-chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . Html::encode(implode(', ', $series)) . '" xmlns="http://www.w3.org/2000/svg">';
    for ($i = 0, $v = $low; $v <= $high + $step / 2; $v = $low + $step * ++$i) {
      $svg .= '<line class="grid" x1="' . $left . '" x2="' . ($w - $right) . '" y1="' . round($yy($v), 1) . '" y2="' . round($yy($v), 1) . '"/>';
      $svg .= '<text class="axis" x="' . ($left - 8) . '" y="' . round($yy($v) + 4, 1) . '" text-anchor="end">' . Html::encode(static::num($v)) . '</text>';
    }
    $every = max(1, (int) ceil($count / 12));
    foreach ($rows as $i => $row) {
      if ($i % $every === 0) {
        $svg .= '<text class="axis" x="' . round($x($i), 1) . '" y="' . ($h - 14) . '" text-anchor="middle">' . Html::encode($row[$labelColumn]) . '</text>';
      }
    }
    foreach ($series as $name) {
      $points = [];
      foreach ($rows as $i => $row) {
        $points[] = round($x($i), 1) . ',' . round($yy((float) $row[$name]), 1);
      }
      $svg .= '<polyline class="line s' . $colors[$name] . '" fill="none" points="' . implode(' ', $points) . '"/>';
    }
    foreach ($series as $name) {
      foreach ($rows as $i => $row) {
        $cx = round($x($i), 1);
        $cy = round($yy((float) $row[$name]), 1);
        $tip = Html::encode($row[$labelColumn] . ', ' . $name . ': ' . $row[$name]);
        if ($count <= 36) {
          $svg .= '<circle class="dot s' . $colors[$name] . '" cx="' . $cx . '" cy="' . $cy . '" r="3.5"/>';
        }
        $svg .= '<circle class="hit" cx="' . $cx . '" cy="' . $cy . '" r="9"><title>' . $tip . '</title></circle>';
      }
    }

    return $svg . '</svg>';
  }

  /**
   * @return string the SVG of a horizontal bar chart of one value column
   */
  protected static function bars(array $rows, $labelColumn, $y)
  {
    $w = self::WIDTH;
    $left = 220;
    $right = 70;
    $barHeight = 18;
    $gap = 6;
    $top = 6;
    $h = $top * 2 + count($rows) * ($barHeight + $gap);
    $values = array_map('floatval', array_column($rows, $y));
    $low = min(0, min($values));
    $high = max(0, max($values));
    $span = $high - $low > 0 ? $high - $low : 1;
    $plot = $w - $left - $right;
    $zero = $left + $plot * (0 - $low) / $span;
    $svg = '<svg class="query-chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . Html::encode($y) . '" xmlns="http://www.w3.org/2000/svg">';
    foreach ($rows as $i => $row) {
      $yPos = $top + $i * ($barHeight + $gap);
      $length = $plot * abs($values[$i]) / $span;
      $x0 = $values[$i] < 0 ? $zero - $length : $zero;
      $label = (string) $row[$labelColumn];
      $short = mb_strlen($label) > 30 ? mb_substr($label, 0, 29) . '…' : $label;
      $tip = Html::encode($label . ', ' . $y . ': ' . $row[$y]);
      $svg .= '<text class="axis" x="' . ($left - 8) . '" y="' . ($yPos + $barHeight - 5) . '" text-anchor="end">' . Html::encode($short) . '</text>';
      $svg .= '<rect class="bar s1" x="' . round($x0, 1) . '" y="' . $yPos . '" width="' . round($length, 1) . '" height="' . $barHeight . '" rx="4"><title>' . $tip . '</title></rect>';
      $svg .= '<text class="axis" x="' . round($x0 + $length + 6, 1) . '" y="' . ($yPos + $barHeight - 5) . '">' . Html::encode($row[$y]) . '</text>';
    }

    if ($low < 0) {
      $svg .= '<line class="grid" x1="' . round($zero, 1) . '" x2="' . round($zero, 1) . '" y1="0" y2="' . $h . '"/>';
    }

    return $svg . '</svg>';
  }
}
