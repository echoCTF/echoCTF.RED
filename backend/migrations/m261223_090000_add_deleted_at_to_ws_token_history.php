<?php

use yii\db\Migration;

class m261223_090000_add_deleted_at_to_ws_token_history extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%ws_token_history}}', 'deleted_at', $this->dateTime());
    $this->createIndex('idx-ws_token_history-token', '{{%ws_token_history}}', 'token');
    $this->createIndex('idx-ws_token_history-player_id', '{{%ws_token_history}}', 'player_id');
  }

  public function safeDown()
  {
    $this->dropIndex('idx-ws_token_history-player_id', '{{%ws_token_history}}');
    $this->dropIndex('idx-ws_token_history-token', '{{%ws_token_history}}');
    $this->dropColumn('{{%ws_token_history}}', 'deleted_at');
  }
}
