<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%player_suspend}}`.
 *
 * A row holds why a player was suspended. `message` is shown to the player on
 * the suspended page together with the default message, `reason` is for the
 * administrators only. `type` is `manual` for a suspension by an administrator
 * and `inactivity` for one by the `player/suspend-inactive` command.
 */
class m261216_160000_create_player_suspend_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%player_suspend}}', [
      'player_id' => $this->integer(10)->unsigned()->notNull(),
      'message' => $this->text()->null(),
      'reason' => $this->text()->null(),
      'type' => $this->string(16)->notNull()->defaultValue('manual'),
      'created_at' => $this->datetime()->null(),
      'PRIMARY KEY(player_id)',
    ]);
    $this->addForeignKey('fk-player_suspend-player_id', '{{%player_suspend}}', 'player_id', '{{%player}}', 'id', 'CASCADE', 'CASCADE');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%player_suspend}}');
  }
}
