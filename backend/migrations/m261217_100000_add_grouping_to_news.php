<?php

use yii\db\Migration;

/**
 * Limit a news entry to the players of a grouping (player.academic).
 * NULL means the entry is visible to all the players.
 */
class m261217_100000_add_grouping_to_news extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%news}}', 'grouping', $this->tinyInteger()->null()->defaultValue(null));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%news}}', 'grouping');
  }
}
