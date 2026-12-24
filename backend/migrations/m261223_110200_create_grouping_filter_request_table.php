<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%grouping_filter_request}}`, the filters
 * that owners of a grouping ask for and an admin approves or rejects.
 */
class m261223_110200_create_grouping_filter_request_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%grouping_filter_request}}', [
      'id' => $this->primaryKey(),
      'grouping_id' => $this->smallInteger()->notNull(),
      'filter' => "ENUM('CIDR','EMAIL','USERNAME') NOT NULL",
      'value' => $this->string(255)->notNull(),
      'status' => "ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'",
      'created_at' => $this->datetime()->notNull(),
    ]);
    $this->createIndex('{{%idx-grouping_filter_request-grouping_id}}', '{{%grouping_filter_request}}', 'grouping_id');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%grouping_filter_request}}');
  }
}
