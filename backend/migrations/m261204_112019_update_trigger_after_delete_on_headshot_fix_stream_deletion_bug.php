<?php

use yii\db\Migration;

class m261204_112019_update_trigger_after_delete_on_headshot_fix_stream_deletion_bug extends Migration
{
  public $DROP_SQL = "DROP TRIGGER IF EXISTS {{%tad_headshot}}";
  public $CREATE_SQL = "CREATE TRIGGER {{%tad_headshot}} AFTER DELETE ON {{%headshot}} FOR EACH ROW
  thisBegin:BEGIN
  IF (@TRIGGER_CHECKS = FALSE) THEN
      LEAVE thisBegin;
  END IF;
  UPDATE target_state SET total_headshots=total_headshots-1,timer_avg=(SELECT ifnull(round(avg(timer)),0) FROM headshot WHERE target_id=OLD.target_id) WHERE id=OLD.target_id;
  DELETE FROM stream WHERE player_id=OLD.player_id AND model_id=OLD.target_id and model='headshot';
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
