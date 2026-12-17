<?php

use yii\db\Migration;

/**
 * Gives the saved queries that read a window of complete calendar months the placeholders `:start` and
 * `:end`, so the Run page can show a date range for them. The default range is the same window as before, 24 months,
 * and 12 months for D1 and F1 (the first line `-- range 12 months`). A query is only changed when its SQL has
 * the exact old date expressions and no other use of CURRENT_DATE, a query that was edited is not touched.
 * B1 (rolling 12 months, no end date) and the year over year queries keep their dates.
 */
class m261217_130000_saved_query_date_range_placeholders extends Migration
{
  /** @var int[] id => months of the old window */
  public $queries = ['B3' => 24, 'C1' => 24, 'C2' => 24, 'C3' => 24, 'D1' => 12, 'D3' => 24, 'E1' => 24, 'F1' => 12, 'F2' => 24];

  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    foreach ($this->queries as $id => $months) {
      $sql = $this->sql($id);
      if ($sql === null || strpos($sql, ':start') !== false) {
        continue;
      }
      $start = "DATE_FORMAT(CURRENT_DATE - INTERVAL $months MONTH, '%Y-%m-01')";
      $end = "DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')";
      $new = str_replace([$start, $end], [':start', ':end'], $sql);
      if (substr_count($sql, $start) === 0 || substr_count($sql, $start) !== substr_count($sql, $end) || strpos($new, 'CURRENT_DATE') !== false) {
        continue;
      }
      if ($months !== 24) {
        $new = "-- range $months months\n" . $new;
      }
      $this->update('{{%saved_query}}', ['query_sql' => $new], ['id' => $id]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    foreach ($this->queries as $id => $months) {
      $sql = $this->sql($id);
      if ($sql === null || strpos($sql, ':start') === false) {
        continue;
      }
      $old = str_replace(
        [':start', ':end', "-- range $months months\n"],
        ["DATE_FORMAT(CURRENT_DATE - INTERVAL $months MONTH, '%Y-%m-01')", "DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')", ''],
        $sql
      );
      $this->update('{{%saved_query}}', ['query_sql' => $old], ['id' => $id]);
    }
  }

  /**
   * @param string $id
   * @return string|null the SQL of the saved query, null when it does not exist
   */
  protected function sql($id)
  {
    $sql = (new \yii\db\Query())->select('query_sql')->from('{{%saved_query}}')->where(['id' => $id])->scalar();

    return $sql === false ? null : $sql;
  }
}
