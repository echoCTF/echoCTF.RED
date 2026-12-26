<?php

use yii\db\Migration;

class m261225_220300_create_procedure_VPN_LOGIN extends Migration
{
  public function up()
  {
    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_LOGIN`");
    $this->execute(<<<'SQL'
CREATE PROCEDURE `VPN_LOGIN`(IN usid BIGINT, IN  assignedIP INT UNSIGNED, IN remoteIP INT UNSIGNED)
BEGIN
  DECLARE ip_limit, is_vip, connected, allowance, limited INT DEFAULT 0;

  -- Check that player exists and not on the vpn already
  IF (SELECT COUNT(*) FROM player WHERE id=usid AND status=10)>0 AND memc_get(CONCAT('ovpn:',usid)) IS NULL THEN
    SET ip_limit=CAST(COALESCE(memc_get('sysconfig:vpn_ip_limit'),0) AS UNSIGNED);
    SET is_vip=CAST(COALESCE(memc_get('sysconfig:all_players_vip'),0) AS UNSIGNED);
    -- Subscribers are VIP too, if the lookup fails is_vip is left as is
    BEGIN
      DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
      SELECT COALESCE(NULLIF(is_vip,0),COUNT(*)) INTO is_vip FROM player_vpn_allowance WHERE player_id=usid;
    END;
    -- Limit the number of players connected from the same remote IP
    IF ip_limit>0 AND is_vip=0 AND (SELECT COUNT(*) FROM vpn_ip_whitelist WHERE (remoteIP & mask)=(ip & mask) AND (ends_at IS NULL OR ends_at>NOW()))=0 THEN
      SELECT COUNT(*) INTO connected FROM player_last WHERE vpn_remote_address=remoteIP AND vpn_local_address IS NOT NULL AND id<>usid;
      IF connected>=ip_limit THEN
        -- The highest allowance of the players connected from this IP, including this one, applies to all of them
        BEGIN
          DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET allowance=0;
          SELECT COALESCE(MAX(vpn_ip_limit),0) INTO allowance FROM player_vpn_allowance
          WHERE player_id=usid OR player_id IN (SELECT id FROM player_last WHERE vpn_remote_address=remoteIP AND vpn_local_address IS NOT NULL AND id<>usid);
        END;
        IF connected>=GREATEST(ip_limit,allowance) THEN
          SET limited=1;
        END IF;
      END IF;
    END IF;

    IF limited=1 THEN
      -- Notify only once every 5 minutes, clients keep retrying while rejected
      IF memc_add(CONCAT('vpn_ip_limit:',usid),remoteIP,300) THEN
        SELECT 'IPLIMIT' as '';
      ELSE
        SELECT 'IPLIMIT_REPEAT' as '';
      END IF;
    ELSE
      -- Set the player logged in
      UPDATE `player_last` SET `on_vpn`=NOW(), `vpn_local_address`=assignedIP, `vpn_remote_address`=remoteIP WHERE `id`=usid;
      -- Bring all networks for the client
      CALL get_player_pf_networks(usid);
    END IF;
  ELSE
    SELECT 'LOGGEDIN' as '';
  END IF;
END
SQL);
  }

  public function down()
  {
    $this->execute("DROP PROCEDURE IF EXISTS `VPN_LOGIN`");
  }
}
