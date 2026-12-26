<?php

use yii\db\Migration;

class m261225_220100_create_trigger_before_insert_on_findingsd extends Migration
{
  public function up()
  {
    parse_str(strtr(substr(Yii::$app->db->dsn, 6), ';', '&'), $dsn);
    $port = Yii::$app->controller->memcPort;

    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");
    $this->execute("DROP TRIGGER IF EXISTS `tbi_tcpdump_bh`");
    $this->execute(<<<SQL
CREATE TRIGGER tbi_tcpdump_bh BEFORE INSERT ON findingsd FOR EACH ROW
BEGIN
  DECLARE _PLAYER_ID, _FINDING_ID, _TARGET_ID, _TEAM_ID, CLAIMED_BEFORE, mac_auth, trust_user_ip,teams INT(11) DEFAULT NULL;
  DECLARE userMAC VARCHAR(32) DEFAULT NULL;

  IF (select memc_server_count()<1) THEN
    select memc_servers_set('{$dsn['host']}:{$port}') INTO @memc_server_set_status;
  END IF;
  SELECT memc_get('sysconfig:debug') INTO @debug;
  SELECT memc_get('sysconfig:mac_auth') INTO mac_auth;
  SELECT memc_get('sysconfig:teams') INTO teams;

  SELECT memc_get(CONCAT('target:',NEW.dstip)) INTO _TARGET_ID;
  IF _TARGET_ID IS NOT NULL THEN
    SELECT memc_get(CONCAT('finding:',NEW.proto,':',ifnull(NEW.dstport,0), ':', _TARGET_ID )) INTO _FINDING_ID;
  END IF;

  IF _FINDING_ID IS NOT NULL AND _FINDING_ID>0 THEN
    IF mac_auth IS NOT NULL AND mac_auth=1 THEN
      SELECT memc_get(CONCAT('arpdat:',NEW.srcip)) INTO userMAC;
      SELECT memc_get(CONCAT('player_mac:',userMAC)) INTO _PLAYER_ID;
    ELSE
      SELECT memc_get(CONCAT('ovpn:',INET_NTOA(NEW.srcip))) INTO _PLAYER_ID;
    END IF;

    IF @debug IS NOT NULL AND @debug=1 AND teams IS NOT NULL AND teams=1 THEN
      SELECT memc_get(CONCAT('team_player:',_PLAYER_ID)) INTO _TEAM_ID;
    END IF;
    SELECT memc_get(CONCAT('player_finding:',_PLAYER_ID, ':', _FINDING_ID)) INTO CLAIMED_BEFORE;
  END IF;
  IF @debug IS NOT NULL AND @debug=1 THEN
    INSERT DELAYED into debuglogs (msg) VALUES (CONCAT('[BEFORE FINDING] _TARGET_ID:',ifnull(_TARGET_ID,0),' _PLAYER_ID:',ifnull(_PLAYER_ID,0),' _FINDING_ID:',ifnull(_FINDING_ID,0),' _TEAM_ID:',ifnull(_TEAM_ID,'-'),' CLAIMED BEFORE ID:', ifnull(CLAIMED_BEFORE,0)));
  END IF;
--  IF _PLAYER_ID IS NOT NULL AND _FINDING_ID IS NOT NULL AND _FINDING_ID>0 AND memc_get(CONCAT('target_ondemand_heartbeat:',_TARGET_ID)) IS NULL THEN
--    -- we set it before the insert to reduce the number of queries
--    DO memc_set(CONCAT('target_ondemand_heartbeat:',_TARGET_ID),UNIX_TIMESTAMP(now()),60);
--    UPDATE target_ondemand SET heartbeat=NOW() WHERE target_id=_TARGET_ID AND state>0;
--  END IF;
  IF _PLAYER_ID IS NOT NULL AND _FINDING_ID IS NOT NULL AND _FINDING_ID>0 AND CLAIMED_BEFORE IS NULL THEN
    -- we set it before the insert to reduce the number of queries
    INSERT IGNORE INTO player_finding (finding_id,player_id) VALUES(_FINDING_ID,_PLAYER_ID);
    IF @debug IS NOT NULL AND @debug=1 THEN
      INSERT DELAYED into debuglogs (msg) VALUES (CONCAT('[AFTER FINDING] _TARGET_ID:',ifnull(_TARGET_ID,0),' _PLAYER_ID:',ifnull(_PLAYER_ID,0),' _FINDING_ID:',ifnull(_FINDING_ID,0),' _TEAM_ID:',ifnull(_TEAM_ID,'-'),' CLAIMED BEFORE ID:', ifnull(CLAIMED_BEFORE,0)));
    END IF;
  END IF; /* END count target_mem */
END
SQL);
  }

  public function down()
  {
    $this->execute("DROP TRIGGER IF EXISTS `tbi_tcpdump_bh`");
  }
}
