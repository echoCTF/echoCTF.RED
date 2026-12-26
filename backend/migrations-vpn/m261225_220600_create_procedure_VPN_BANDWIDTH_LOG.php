<?php

use yii\db\Migration;

class m261225_220600_create_procedure_VPN_BANDWIDTH_LOG extends Migration
{
  public function up()
  {
    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_BANDWIDTH_LOG`");
    $this->execute(<<<'SQL'
CREATE PROCEDURE `VPN_BANDWIDTH_LOG`(IN usid BIGINT, IN assignedIP INT UNSIGNED, IN bytesReceived BIGINT UNSIGNED, IN bytesSent BIGINT UNSIGNED, IN sessionDuration INT UNSIGNED)
BEGIN
  IF (SELECT COUNT(*) FROM player WHERE id=usid AND status=10)>0 AND (SELECT COUNT(*) FROM player_bandwidth_exclusion WHERE player_id=usid)=0 THEN
    INSERT INTO player_bandwidth (player_id, vpn_local_address, bytes_received, bytes_sent, duration) VALUES (usid, assignedIP, bytesReceived, bytesSent, sessionDuration);
  END IF;
END
SQL);
  }

  public function down()
  {
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_BANDWIDTH_LOG`");
  }
}
