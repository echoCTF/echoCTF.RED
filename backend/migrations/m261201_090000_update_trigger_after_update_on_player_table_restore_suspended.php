<?php

use yii\db\Migration;

class m261201_090000_update_trigger_after_update_on_player_table_restore_suspended extends Migration
{
  public $DROP_SQL="DROP TRIGGER IF EXISTS {{%tau_player}}";
  public $CREATE_SQL="CREATE TRIGGER {{%tau_player}} AFTER UPDATE ON {{%player}} FOR EACH ROW
  thisBegin:BEGIN
  DECLARE ltitle VARCHAR(30) DEFAULT 'Joined the platform';
  DECLARE lmonth INT;
  DECLARE lmonthly BIGINT DEFAULT NULL;
  IF (@TRIGGER_CHECKS = FALSE) THEN
    LEAVE thisBegin;
  END IF;

  IF NOT (NEW.username <=> OLD.username) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'username',OLD.username,NEW.username);
  END IF;
  IF NOT (NEW.email <=> OLD.email) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'email',OLD.email,NEW.email);
  END IF;
  IF NOT (NEW.fullname <=> OLD.fullname) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'fullname',OLD.fullname,NEW.fullname);
  END IF;
  IF NOT (NEW.academic <=> OLD.academic) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'academic',OLD.academic,NEW.academic);
  END IF;
  IF NOT (NEW.status <=> OLD.status) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'status',OLD.status,NEW.status);
  END IF;
  IF NOT (NEW.type <=> OLD.type) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'type',OLD.type,NEW.type);
  END IF;

  IF (select memc_server_count()<1) THEN
    select memc_servers_set('127.0.0.1') INTO @memc_server_set_status;
  END IF;

  IF NEW.type!=OLD.type THEN
    SELECT memc_set(CONCAT('player_type:',NEW.id), NEW.type) INTO @devnull;
  END IF;

  IF ( NEW.status=0 OR NEW.status=1 ) AND OLD.status=10 THEN
    INSERT INTO archived_stream SELECT * FROM stream WHERE player_id=NEW.id;
    DELETE FROM stream WHERE player_id=NEW.id;
    DELETE FROM team WHERE owner_id=NEW.id;
    DELETE FROM team_player WHERE player_id=NEW.id;
    DELETE FROM `notification` WHERE player_id=NEW.id;
    IF NEW.status=0 THEN
      DELETE FROM writeup WHERE player_id=NEW.id;
      DELETE FROM headshot WHERE player_id=NEW.id;
      DELETE FROM target_player_state WHERE player_id=NEW.id;
      DELETE FROM player_score WHERE player_id=NEW.id;
      DELETE FROM challenge_solver WHERE player_id=NEW.id;
      DELETE FROM writeup_rating WHERE player_id=NEW.id;
      DELETE FROM player_target_help WHERE player_id=NEW.id;
    END IF;
  ELSEIF NEW.status=10 AND (OLD.status=0 OR OLD.status=1) THEN
    SET lmonth=EXTRACT(YEAR_MONTH FROM NOW());
    SELECT points INTO lmonthly FROM player_score_monthly WHERE player_id=NEW.id AND dated_at=lmonth;
    INSERT INTO stream SELECT * FROM archived_stream WHERE player_id=NEW.id;
    IF lmonthly IS NULL THEN
      DELETE FROM player_score_monthly WHERE player_id=NEW.id AND dated_at=lmonth;
    ELSE
      UPDATE player_score_monthly SET points=lmonthly, ts=ts WHERE player_id=NEW.id AND dated_at=lmonth;
    END IF;
    INSERT INTO player_score_monthly (player_id, points, dated_at)
      SELECT player_id, SUM(points), EXTRACT(YEAR_MONTH FROM ts) FROM archived_stream WHERE player_id=NEW.id AND points!=0 GROUP BY EXTRACT(YEAR_MONTH FROM ts)
      ON DUPLICATE KEY UPDATE points=VALUES(points);
    DELETE FROM archived_stream WHERE player_id=NEW.id;
  ELSEIF NEW.status=10 AND (OLD.status=9 OR OLD.status=8) THEN
    DELETE FROM player_token WHERE player_id=NEW.id AND `type`='email_verification';
  END IF;
  END";

  public $OLD_SQL="CREATE TRIGGER {{%tau_player}} AFTER UPDATE ON {{%player}} FOR EACH ROW
  thisBegin:BEGIN
  DECLARE ltitle VARCHAR(30) DEFAULT 'Joined the platform';
  IF (@TRIGGER_CHECKS = FALSE) THEN
    LEAVE thisBegin;
  END IF;

  IF NOT (NEW.username <=> OLD.username) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'username',OLD.username,NEW.username);
  END IF;
  IF NOT (NEW.email <=> OLD.email) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'email',OLD.email,NEW.email);
  END IF;
  IF NOT (NEW.fullname <=> OLD.fullname) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'fullname',OLD.fullname,NEW.fullname);
  END IF;
  IF NOT (NEW.academic <=> OLD.academic) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'academic',OLD.academic,NEW.academic);
  END IF;
  IF NOT (NEW.status <=> OLD.status) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'status',OLD.status,NEW.status);
  END IF;
  IF NOT (NEW.type <=> OLD.type) THEN
    INSERT INTO player_audit (player_id,field,old_value,new_value) VALUES (NEW.id,'type',OLD.type,NEW.type);
  END IF;

  IF (select memc_server_count()<1) THEN
    select memc_servers_set('127.0.0.1') INTO @memc_server_set_status;
  END IF;

  IF NEW.type!=OLD.type THEN
    SELECT memc_set(CONCAT('player_type:',NEW.id), NEW.type) INTO @devnull;
  END IF;

  IF ( NEW.status=0 OR NEW.status=1 ) AND OLD.status=10 THEN
    INSERT INTO archived_stream SELECT * FROM stream WHERE player_id=NEW.id;
    DELETE FROM stream WHERE player_id=NEW.id;
    DELETE FROM team WHERE owner_id=NEW.id;
    DELETE FROM team_player WHERE player_id=NEW.id;
    DELETE FROM `notification` WHERE player_id=NEW.id;
    IF NEW.status=0 THEN
      DELETE FROM writeup WHERE player_id=NEW.id;
      DELETE FROM headshot WHERE player_id=NEW.id;
      DELETE FROM target_player_state WHERE player_id=NEW.id;
      DELETE FROM player_score WHERE player_id=NEW.id;
      DELETE FROM challenge_solver WHERE player_id=NEW.id;
      DELETE FROM writeup_rating WHERE player_id=NEW.id;
      DELETE FROM player_target_help WHERE player_id=NEW.id;
    END IF;
  ELSEIF NEW.status=10 AND OLD.status=0 THEN
    INSERT INTO stream SELECT * FROM archived_stream WHERE player_id=NEW.id;
    DELETE FROM archived_stream WHERE player_id=NEW.id;
  ELSEIF NEW.status=10 AND (OLD.status=9 OR OLD.status=8) THEN
    DELETE FROM player_token WHERE player_id=NEW.id AND `type`='email_verification';
  END IF;
  END";

  public function up()
  {
    $this->db->createCommand($this->DROP_SQL)->execute();
    $this->db->createCommand($this->CREATE_SQL)->execute();
  }

  public function down()
  {
    $this->db->createCommand($this->DROP_SQL)->execute();
    $this->db->createCommand($this->OLD_SQL)->execute();
  }
}
