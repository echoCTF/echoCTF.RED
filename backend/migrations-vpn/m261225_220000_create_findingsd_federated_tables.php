<?php

use yii\db\Migration;

class m261225_220000_create_findingsd_federated_tables extends Migration
{
  public function up()
  {
    $db = Yii::$app->db;
    parse_str(strtr(substr($db->dsn, 6), ';', '&'), $dsn);
    $central = "mysql://{$db->username}:{$db->password}@{$dsn['host']}:3306/{$dsn['dbname']}";

    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");

    $this->execute("DROP TABLE IF EXISTS `findingsd`");
    $this->execute("CREATE TABLE `findingsd` (
  srchw CHAR(17) NOT NULL DEFAULT 'ff',
  dsthw CHAR(17) NOT NULL DEFAULT 'ff',
  `size` INT NOT NULL DEFAULT 0,
  proto ENUM('tcp','udp','icmp','tell') default 'tcp',
  srcip BIGINT UNSIGNED default 0,
  dstip BIGINT UNSIGNED default 0,
  dstport INT DEFAULT 0
) ENGINE=BLACKHOLE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $this->execute("DROP TABLE IF EXISTS `player_finding`");
    $this->execute("CREATE TABLE player_finding (
  `player_id` int UNSIGNED NOT NULL,
  `finding_id` int(11) NOT NULL,
  `ts` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (player_id,finding_id)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player_finding'");

    $this->execute("DROP TABLE IF EXISTS `player_last`");
    $this->execute("CREATE TABLE `player_last` (
  `id` int(11) NOT NULL,
  `ts` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `on_pui` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `on_vpn` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `vpn_remote_address` int(11) UNSIGNED DEFAULT NULL,
  `vpn_local_address` int(11) UNSIGNED DEFAULT NULL
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player_last'");

    $this->execute("DROP TABLE IF EXISTS `player`");
    $this->execute("CREATE TABLE `player` (
  `id` int(10) unsigned NOT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` int(11) DEFAULT '0'
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player'");

    $this->execute("DROP TABLE IF EXISTS `team_player`");
    $this->execute("CREATE TABLE `team_player` (
  `id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `player_id` int(11) unsigned NOT NULL,
  `approved` tinyint(1) DEFAULT 0,
  `ts` timestamp NOT NULL
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/team_player'");

    $this->execute("DROP TABLE IF EXISTS `network`");
    $this->execute("CREATE TABLE `network` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `public` tinyint(1) DEFAULT '1',
  `ts` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `active` tinyint(1) DEFAULT '1',
  `codename` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/network'");

    $this->execute("DROP TABLE IF EXISTS `network_player`");
    $this->execute("CREATE TABLE `network_player` (
  `network_id` int(11) NOT NULL,
  `player_id` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`network_id`,`player_id`),
  KEY `idx-network_player-network_id` (`network_id`),
  KEY `idx-network_player-player_id` (`player_id`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/network_player'");

    $this->execute("DROP TABLE IF EXISTS `target_ondemand`");
    $this->execute("CREATE TABLE `target_ondemand` (
  `target_id` int(11) NOT NULL,
  `player_id` int(11) unsigned DEFAULT NULL,
  `state` tinyint(3) NOT NULL DEFAULT '-1',
  `heartbeat` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/target_ondemand'");

    $this->execute("DROP TABLE IF EXISTS `target_instance`");
    $this->execute("CREATE TABLE `target_instance` (
  `player_id` int(11) unsigned NOT NULL,
  `target_id` int(11) NOT NULL,
  `ip` int(11) unsigned DEFAULT 0,
  `reboot` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `updated_at` datetime(3) NOT NULL DEFAULT current_timestamp(3),
  `team_allowed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/target_instance'");

    $this->execute("DROP TABLE IF EXISTS `target`");
    $this->execute("CREATE TABLE `target` (
  `id` int(11) NOT NULL,
  `name` varchar(255)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/target'");

    $this->execute("DROP TABLE IF EXISTS `player_ssl`");
    $this->execute("CREATE TABLE `player_ssl` (
  `player_id` int(10) unsigned NOT NULL,
  `serial` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`player_id`),
  UNIQUE KEY `serial` (`serial`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player_ssl'");

    $this->execute("DROP TABLE IF EXISTS `private_network`");
    $this->execute("CREATE TABLE `private_network` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) unsigned DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `team_accessible` tinyint(1) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx-private_network-player_id` (`player_id`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/private_network'");

    $this->execute("DROP TABLE IF EXISTS `private_network_target`");
    $this->execute("CREATE TABLE `private_network_target` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `private_network_id` int(11) DEFAULT NULL,
  `target_id` int(11) NOT NULL,
  `ip` int(11) unsigned DEFAULT NULL,
  `state` smallint(6) unsigned DEFAULT 0,
  `server_id` int(11) DEFAULT NULL,
  `ipoctet` varchar(15),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx-unique-private_network_id-target_id` (`private_network_id`,`target_id`),
  KEY `idx-private_network_target-private_network_id` (`private_network_id`),
  KEY `idx-private_network_target-server_id` (`server_id`),
  KEY `idx-private_network_target-target_id` (`target_id`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/private_network_target'");

    $this->execute("DROP TABLE IF EXISTS `player_bandwidth`");
    $this->execute("CREATE TABLE `player_bandwidth` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `player_id` int(11) NOT NULL,
  `vpn_local_address` int(11) unsigned DEFAULT NULL,
  `bytes_received` bigint(20) unsigned NOT NULL DEFAULT 0,
  `bytes_sent` bigint(20) unsigned NOT NULL DEFAULT 0,
  `duration` int(11) unsigned NOT NULL DEFAULT 0,
  `ts` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx-player_bandwidth-player_id` (`player_id`),
  KEY `idx-player_bandwidth-ts` (`ts`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player_bandwidth'");

    $this->execute("DROP TABLE IF EXISTS `player_bandwidth_exclusion`");
    $this->execute("CREATE TABLE `player_bandwidth_exclusion` (
  `player_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`player_id`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player_bandwidth_exclusion'");

    $this->execute("DROP TABLE IF EXISTS `vpn_ip_whitelist`");
    $this->execute("CREATE TABLE `vpn_ip_whitelist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` int(10) unsigned NOT NULL,
  `mask` int(10) unsigned NOT NULL DEFAULT 4294967295,
  `description` text DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx-vpn_ip_whitelist-ip` (`ip`)
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/vpn_ip_whitelist'");

    $this->execute("DROP TABLE IF EXISTS `player_vpn_allowance`");
    $this->execute("CREATE TABLE `player_vpn_allowance` (
  `player_id` int(11) NOT NULL,
  `vpn_ip_limit` bigint(21) unsigned DEFAULT NULL
) ENGINE=FEDERATED DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci CONNECTION='$central/player_vpn_allowance'");

    $this->execute("DROP TABLE IF EXISTS `debuglogs`");
    $this->execute("CREATE TABLE debuglogs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  msg longtext
) engine=myisam");
  }

  public function down()
  {
    $this->execute("DROP TABLE IF EXISTS `debuglogs`");
    $this->execute("DROP TABLE IF EXISTS `player_vpn_allowance`");
    $this->execute("DROP TABLE IF EXISTS `vpn_ip_whitelist`");
    $this->execute("DROP TABLE IF EXISTS `player_bandwidth_exclusion`");
    $this->execute("DROP TABLE IF EXISTS `player_bandwidth`");
    $this->execute("DROP TABLE IF EXISTS `private_network_target`");
    $this->execute("DROP TABLE IF EXISTS `private_network`");
    $this->execute("DROP TABLE IF EXISTS `player_ssl`");
    $this->execute("DROP TABLE IF EXISTS `target`");
    $this->execute("DROP TABLE IF EXISTS `target_instance`");
    $this->execute("DROP TABLE IF EXISTS `target_ondemand`");
    $this->execute("DROP TABLE IF EXISTS `network_player`");
    $this->execute("DROP TABLE IF EXISTS `network`");
    $this->execute("DROP TABLE IF EXISTS `team_player`");
    $this->execute("DROP TABLE IF EXISTS `player`");
    $this->execute("DROP TABLE IF EXISTS `player_last`");
    $this->execute("DROP TABLE IF EXISTS `player_finding`");
    $this->execute("DROP TABLE IF EXISTS `findingsd`");
  }
}
