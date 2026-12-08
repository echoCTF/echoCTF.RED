<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%player_bandwidth_exclusion}}`.
 *
 * A row means the bandwidth of the player is not recorded. There is no foreign
 * key on purpose, the row is removed by the `tad_player` trigger.
 */
class m261208_100000_create_player_bandwidth_exclusion_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%player_bandwidth_exclusion}}', [
      'player_id' => $this->integer(10)->unsigned()->notNull(),
      'created_at' => $this->timestamp()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
      'PRIMARY KEY(player_id)',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%player_bandwidth_exclusion}}');
  }
}
