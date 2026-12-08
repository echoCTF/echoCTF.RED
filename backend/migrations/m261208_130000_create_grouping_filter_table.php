<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%grouping_filter}}`.
 *
 * Each row maps a pattern (CIDR, EMAIL regexp or USERNAME regexp) to a
 * grouping (player.academic). The row with the lowest priority wins.
 */
class m261208_130000_create_grouping_filter_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%grouping_filter}}', [
      'id' => $this->primaryKey(),
      'name' => $this->string(255)->notNull(),
      'filter' => "ENUM('CIDR','EMAIL','USERNAME') NOT NULL",
      'value' => $this->string(255)->notNull(),
      'grouping' => $this->tinyInteger()->notNull()->defaultValue(0),
      'priority' => $this->integer()->notNull()->defaultValue(0),
    ]);
    $this->createIndex('{{%idx-grouping_filter-priority}}', '{{%grouping_filter}}', ['priority', 'id']);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%grouping_filter}}');
  }
}
