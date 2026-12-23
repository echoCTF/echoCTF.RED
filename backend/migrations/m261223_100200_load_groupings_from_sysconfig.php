<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Loads the groupings of the `academic_*` sysconfig keys into the `grouping` table.
 * An empty name is filled with the long name.
 */
class m261223_100200_load_groupings_from_sysconfig extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $val = function ($id) {
      return (string) (new Query())->select('val')->from('sysconfig')->where(['id' => $id])->scalar($this->db);
    };
    $count = (int) $val('academic_grouping');
    for ($i = 0; $i < $count; $i++) {
      $this->insert('{{%grouping}}', [
        'id' => $i,
        'name' => $val("academic_$i") ?: $val("academic_{$i}long"),
        'long' => $val("academic_{$i}long"),
        'short' => $val("academic_{$i}short"),
        'icon' => $val("academic_{$i}icon"),
      ]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->delete('{{%grouping}}');
  }
}
