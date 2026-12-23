<?php

use yii\db\Migration;

/**
 * Widens the columns that hold a grouping id from tinyint to smallint and
 * indexes the ones that have no index.
 */
class m261223_100100_alter_grouping_columns_to_smallint extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->alterColumn('{{%player}}', 'academic', 'smallint DEFAULT 0');
    $this->alterColumn('{{%team}}', 'academic', 'smallint DEFAULT 0');
    $this->alterColumn('{{%grouping_filter}}', 'grouping', 'smallint NOT NULL DEFAULT 0');
    $this->alterColumn('{{%grouping_limit}}', 'grouping', 'smallint NOT NULL');
    $this->alterColumn('{{%news}}', 'grouping', 'smallint DEFAULT NULL');
    $this->createIndex('{{%idx-grouping_filter-grouping}}', '{{%grouping_filter}}', 'grouping');
    $this->createIndex('{{%idx-news-grouping}}', '{{%news}}', 'grouping');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropIndex('{{%idx-grouping_filter-grouping}}', '{{%grouping_filter}}');
    $this->dropIndex('{{%idx-news-grouping}}', '{{%news}}');
    $this->alterColumn('{{%player}}', 'academic', 'tinyint(1) DEFAULT 0');
    $this->alterColumn('{{%team}}', 'academic', 'tinyint(1) DEFAULT 0');
    $this->alterColumn('{{%grouping_filter}}', 'grouping', 'tinyint NOT NULL DEFAULT 0');
    $this->alterColumn('{{%grouping_limit}}', 'grouping', 'tinyint NOT NULL');
    $this->alterColumn('{{%news}}', 'grouping', 'tinyint DEFAULT NULL');
  }
}
