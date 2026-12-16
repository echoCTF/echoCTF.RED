<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%player_inactivity_notice}}`.
 *
 * A row means the player was warned by mail that the account is about to be
 * suspended for inactivity, so the warning is sent once. `warned_at` is when
 * the warning was sent. The row is removed when the player shows activity after
 * it, or when the player is suspended.
 */
class m261217_090000_create_player_inactivity_notice_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%player_inactivity_notice}}', [
      'player_id' => $this->integer(10)->unsigned()->notNull(),
      'warned_at' => $this->datetime()->notNull(),
      'PRIMARY KEY(player_id)',
    ]);
    $this->addForeignKey('fk-player_inactivity_notice-player_id', '{{%player_inactivity_notice}}', 'player_id', '{{%player}}', 'id', 'CASCADE', 'CASCADE');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%player_inactivity_notice}}');
  }
}
