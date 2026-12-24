<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%grouping_invite_use}}`, the players who
 * joined through an invite link.
 */
class m261223_110120_create_grouping_invite_use_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%grouping_invite_use}}', [
      'id' => $this->primaryKey(),
      'invite_id' => $this->integer()->notNull(),
      'player_id' => $this->integer()->unsigned()->notNull(),
      'used_at' => $this->datetime()->notNull(),
    ]);
    $this->createIndex('{{%idx-grouping_invite_use-invite_id}}', '{{%grouping_invite_use}}', 'invite_id');
    $this->createIndex('{{%idx-grouping_invite_use-player_id}}', '{{%grouping_invite_use}}', 'player_id');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%grouping_invite_use}}');
  }
}
