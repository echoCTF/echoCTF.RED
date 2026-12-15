<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%grouping_limit}}`.
 *
 * A row caps the number of players of one grouping (player.academic) that the
 * grouping filters can assign on signup, optionally until a date. The product
 * is only a reference to the license that the limit was taken from. A strict
 * limit refuses the signup once the grouping is closed, a limit that is not
 * strict (the default) sends the new player to grouping 0. `message` is an
 * optional text for the player that replaces the default message of both cases.
 */
class m261215_110000_create_grouping_limit_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%grouping_limit}}', [
      'id' => $this->primaryKey(),
      'grouping' => $this->tinyInteger()->notNull(),
      'product_id' => $this->string(40)->null(),
      'max_players' => $this->integer()->unsigned()->notNull(),
      'ends_at' => $this->datetime()->null(),
      'strict' => $this->boolean()->notNull()->defaultValue(0),
      'message' => $this->text()->null(),
      'created_at' => $this->datetime()->null(),
      'updated_at' => $this->datetime()->null(),
    ]);
    $this->createIndex('{{%idx-grouping_limit-grouping}}', '{{%grouping_limit}}', 'grouping', true);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%grouping_limit}}');
  }
}
