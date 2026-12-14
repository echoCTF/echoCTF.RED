<?php

use yii\db\Migration;

/**
 * Remember when a news entry was mailed to the opted-in players, see
 * ./frontend/yii release/mail
 */
class m261214_140000_add_mailed_at_to_news extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%news}}', 'mailed_at', $this->dateTime()->null()->defaultValue(null));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%news}}', 'mailed_at');
  }
}
