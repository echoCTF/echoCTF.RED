<?php

namespace app\commands;

use Yii;
use yii\console\Exception;

class MigrateVpnController extends MigrateController
{
  public $memcPort = 11211;

  public function options($actionID)
  {
    return array_merge(parent::options($actionID), ['memcPort']);
  }

  public function beforeAction($action)
  {
    $db = is_string($this->db) ? Yii::$app->get($this->db, false) : $this->db;
    if ($db === null || !preg_match('/dbname=[^;]+/', $db->dsn)) {
      throw new Exception('No database is configured for dbVpn, see backend/config/db-vpn.php');
    }

    if (!parent::beforeAction($action)) {
      return false;
    }

    if (in_array($action->id, ['up', 'to', 'redo', 'fresh'])) {
      $this->ensureEngine('FEDERATED', 'ha_federatedx');
      $this->ensureEngine('BLACKHOLE', 'ha_blackhole');
    }

    return true;
  }

  protected function ensureEngine($engine, $plugin)
  {
    $support = $this->db->createCommand('SELECT SUPPORT FROM information_schema.ENGINES WHERE ENGINE=:engine', [':engine' => $engine])->queryScalar();
    if ($support === false) {
      $this->stdout("Installing the $engine engine ($plugin)\n");
      $this->db->createCommand("INSTALL SONAME '$plugin'")->execute();
    } elseif ($support === 'NO' || $support === 'DISABLED') {
      throw new Exception("The $engine engine is disabled on the dbVpn server");
    }
  }
}
