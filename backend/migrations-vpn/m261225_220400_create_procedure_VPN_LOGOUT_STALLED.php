<?php

use yii\db\Migration;

class m261225_220400_create_procedure_VPN_LOGOUT_STALLED extends Migration
{
  public function up()
  {
    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_LOGOUT_STALLED`");
    $this->execute(<<<'SQL'
CREATE PROCEDURE `VPN_LOGOUT_STALLED`(IN vpn_server CHAR(15))
BEGIN
  UPDATE player_last SET vpn_remote_address=null, vpn_local_address=null where vpn_remote_address is not null or vpn_local_address is not null;
END
SQL);
  }

  public function down()
  {
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_LOGOUT_STALLED`");
  }
}
