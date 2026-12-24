<?php

use yii\db\Migration;

/**
 * Adds the owner, the product and the pending names of a community grouping.
 * Groupings created by an admin have no owner.
 */
class m261223_110000_add_community_columns_to_grouping extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->addColumn('{{%grouping}}', 'player_id', $this->integer()->unsigned()->null());
    $this->addColumn('{{%grouping}}', 'product_id', $this->string(40)->null());
    $this->addColumn('{{%grouping}}', 'pending_name', $this->string(32)->null());
    $this->addColumn('{{%grouping}}', 'pending_short', $this->string(8)->null());
    $this->createIndex('{{%idx-grouping-player_id}}', '{{%grouping}}', 'player_id', true);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropIndex('{{%idx-grouping-player_id}}', '{{%grouping}}');
    foreach (['player_id', 'product_id', 'pending_name', 'pending_short'] as $column) {
      $this->dropColumn('{{%grouping}}', $column);
    }
  }
}
