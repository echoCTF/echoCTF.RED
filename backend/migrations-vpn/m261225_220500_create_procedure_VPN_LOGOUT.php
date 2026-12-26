<?php

use yii\db\Migration;

class m261225_220500_create_procedure_VPN_LOGOUT extends Migration
{
  public function up()
  {
    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_LOGOUT`");
    $this->execute(<<<'SQL'
CREATE PROCEDURE `VPN_LOGOUT`(IN usid BIGINT, IN  assignedIP INT UNSIGNED, IN remoteIP INT UNSIGNED)
BEGIN
  IF (SELECT COUNT(*) FROM player WHERE id=usid AND status=10)>0 THEN
    UPDATE `player_last` SET vpn_local_address=NULL, vpn_remote_address=NULL WHERE `id`=usid;
    CALL get_player_pf_networks(usid);
  END IF;
END
SQL);
  }

  public function down()
  {
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_LOGOUT`");
  }
}
