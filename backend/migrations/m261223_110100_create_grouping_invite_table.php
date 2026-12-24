<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%grouping_invite}}`, the invite links of a
 * grouping.
 */
class m261223_110100_create_grouping_invite_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%grouping_invite}}', [
      'id' => $this->primaryKey(),
      'grouping_id' => $this->smallInteger()->notNull(),
      'token' => $this->string(32)->notNull()->unique(),
      // a link of a subscriber works once, a link of an admin has no limit
      'single_use' => $this->boolean()->notNull()->defaultValue(1),
      'uses' => $this->integer()->unsigned()->notNull()->defaultValue(0),
      'created_at' => $this->datetime()->notNull(),
    ]);
    $this->createIndex('{{%idx-grouping_invite-grouping_id}}', '{{%grouping_invite}}', 'grouping_id');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%grouping_invite}}');
  }
}
