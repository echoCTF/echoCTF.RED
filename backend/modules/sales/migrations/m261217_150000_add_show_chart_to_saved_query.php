<?php

use yii\db\Migration;

/**
 * Adds `show_chart` to the saved queries. 1 (the default) draws the chart of the
 * Run page when the rows can be drawn, 0 shows the table only.
 */
class m261217_150000_add_show_chart_to_saved_query extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->addColumn('{{%saved_query}}', 'show_chart', $this->boolean()->notNull()->defaultValue(1)->after('query_sql'));
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropColumn('{{%saved_query}}', 'show_chart');
  }
}
