<?php

use yii\db\Migration;

class m261225_220700_create_event_event_shutdown extends Migration
{
  public function up()
  {
    parse_str(strtr(substr(Yii::$app->db->dsn, 6), ';', '&'), $dsn);
    $port = Yii::$app->controller->memcPort;

    $this->execute("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO', time_zone='+00:00'");
    $this->execute("SET NAMES utf8mb4");
    $this->execute("DROP EVENT IF EXISTS `event_shutdown`");
    $this->execute(<<<SQL
CREATE EVENT `event_shutdown` ON SCHEDULE EVERY 5 SECOND STARTS '2020-01-01 00:00:00' ON COMPLETION PRESERVE ENABLE DO
BEGIN
  IF (select memc_server_count()<1) THEN
    select memc_servers_set('{$dsn['host']}:{$port}') INTO @memc_server_set_status;
  END IF;

  IF memc_get('event_finished') IS NOT NULL THEN
    ALTER EVENT `event_shutdown` DISABLE;
    SET @event_path = COALESCE(memc_get('sysconfig:event_finished_path'), '/watch/event_finished');
    SET @sql_cmd  = CONCAT("SELECT sleep(1) INTO OUTFILE ", QUOTE(@event_path));
    EXECUTE IMMEDIATE @sql_cmd;
  END IF;
END
SQL);
  }

  public function down()
  {
    $this->execute("DROP EVENT IF EXISTS `event_shutdown`");
  }
}
