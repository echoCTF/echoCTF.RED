<?php

use yii\db\Migration;

class m261223_100000_create_trigger_after_delete_on_ws_token extends Migration
{
  public $DROP_SQL="DROP TRIGGER IF EXISTS {{%tad_ws_token}}";
  public $CREATE_SQL="CREATE TRIGGER {{%tad_ws_token}} AFTER DELETE ON {{%ws_token}} FOR EACH ROW
  thisBegin:BEGIN
    IF (@TRIGGER_CHECKS = FALSE) THEN
      LEAVE thisBegin;
    END IF;
    UPDATE ws_token_history SET deleted_at=NOW() WHERE token=OLD.token AND player_id<=>OLD.player_id AND deleted_at IS NULL;
  END";

  public function up()
  {
    $this->db->createCommand($this->DROP_SQL)->execute();
    $this->db->createCommand($this->CREATE_SQL)->execute();
  }

  public function down()
  {
    $this->db->createCommand($this->DROP_SQL)->execute();
  }
}
