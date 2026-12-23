<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%grouping}}`.
 *
 * `id` is the value of player.academic and team.academic, 0 is the public group.
 */
class m261223_100000_create_grouping_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%grouping}}', [
      'id' => $this->smallInteger()->notNull(),
      'name' => $this->string(255)->notNull()->defaultValue(''),
      'long' => $this->string(255)->notNull()->defaultValue(''),
      'short' => $this->string(255)->notNull()->defaultValue(''),
      'icon' => $this->string(255)->notNull()->defaultValue(''),
    ]);
    $this->addPrimaryKey('{{%pk-grouping}}', '{{%grouping}}', 'id');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%grouping}}');
  }
}
