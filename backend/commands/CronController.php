<?php

namespace app\commands;

use yii\console\Controller;
use yii\helpers\ArrayHelper;
use Docker\DockerClientFactory;
use app\modules\activity\models\SpinQueue;
use app\modules\activity\models\SpinHistory;
use app\modules\gameplay\models\Target;
use app\components\Pf;
use Docker\Docker;
use app\modules\infrastructure\models\DockerContainer;
use app\modules\infrastructure\models\TargetInstance;
use app\modules\infrastructure\models\PrivateNetworkTarget;
use app\modules\infrastructure\models\Server;
use app\modules\infrastructure\models\TargetInstanceAudit;
use app\modules\infrastructure\models\NetworkTargetSchedule as NTS;
use app\modules\gameplay\models\NetworkTarget;
use app\modules\settings\models\Openvpn;
use app\modules\activity\models\PlayerLast;

/**
 * @method docker_connect()
 * @method containers_list()
 */
class CronController extends Controller
{
  const ACTION_START = 0;
  const ACTION_RESTART = 1;
  const ACTION_DESTROY = 2;
  const ACTION_EXPIRED = 3;

  /*
   * Perofrm all needed cron operations for the VPN
   */
  public function actionIndex()
  {
    if (file_exists("/tmp/cron-index.lock")) {
      echo date("Y-m-d H:i:s ") . "CronIndex: /tmp/cron-index.lock exists, skipping execution\n";
      return;
    }
    touch("/tmp/cron-index.lock");
    try {
      $this->actionTargetNetMigration();
      $this->actionSpinQueue();
      $this->actionOndemand();
      $this->actionPf(true);
    } catch (\PDOException | \yii\db\Exception $e) {
      \Yii::error($e->getMessage(), 'cron-index');
      \Yii::$app->db->close();
      echo "cron/index: " . $e->getMessage(), "\n";
      throw $e;
    } catch (\Throwable $e) {
      echo "cron/index: " . $e->getMessage(), "\n";
    } finally {
      @unlink("/tmp/cron-index.lock");
    }
  }

  public function actionTargetNetMigration()
  {
    if (file_exists("/tmp/cron-targetnetmigration.lock")) {
      echo date("Y-m-d H:i:s ") . "TargetNetMigrations: /tmp/cron-targetnetmigration.lock exists, skipping execution\n";
      return;
    }
    touch("/tmp/cron-targetnetmigration.lock");
    try {
      // Get schedules that need to be processed
      $q = NTS::find()->queue();
      foreach ($q->all() as $entry) {
        printf("Processing target: %s\n", $entry->target->name);

        // target scheduled to be removed from a network
        if ($entry->network_id === null && $entry->target->network !== null) {
          printf("Removing from network %s\n", $entry->target->network->name);
          // remove target from old pf table
          // the rules and other pf entries will be synced
          if ($entry->target->ip !== null)
            Pf::del_table_ip($entry->target->network->codename, $entry->target->ipoctet);
          // short lived transactions
          $transaction = \Yii::$app->db->beginTransaction();
          try {
            $entry->trigger($entry::EVENT_TARGET_MIGRATE);
            $entry->target->networkTarget->delete();
            if ($entry->delete() === false)
              throw new \Exception('Failed to delete migration for ' . $entry->target->name);
            $transaction->commit();
          } catch (\Throwable $e) {
            echo "Error: ", $e->getMessage();
            $transaction->rollBack();
          }
        } elseif ($entry->network_id !== null) {
          printf("Moving to network %s\n", $entry->network->name);
          $transaction = \Yii::$app->db->beginTransaction();
          try {
            if ($entry->target->network === null) {
              $NT = new NetworkTarget;
            } else {
              if ($entry->target->ip !== null)
                Pf::del_table_ip($entry->target->network->codename, $entry->target->ipoctet);
              $NT = $entry->target->networkTarget;
            }
            $NT->target_id = $entry->target_id;
            $NT->network_id = $entry->network_id;
            $entry->trigger($entry::EVENT_TARGET_MIGRATE);
            if ($NT->save() === false || $entry->delete() === false)
              throw new \Exception('Failed migrate target [' . $entry->target->name . '] to network ', $entry->network->name);
            $transaction->commit();
          } catch (\Throwable $e) {
            $transaction->rollBack();
          }
        }
      }
    } catch (\PDOException | \yii\db\Exception $e) {
      \Yii::error($e->getMessage(), 'target-net-migration');
      \Yii::$app->db->close();
      echo "cron/target-net-migration: ", $e->getMessage(), "\n";
      throw $e;
    } catch (\Throwable $e) {
      echo "cron/target-net-migration: ", $e->getMessage(), "\n";
    } finally {
      @unlink("/tmp/cron-targetnetmigration.lock");
    }
  }

  public function actionPowerOperations()
  {
    if (file_exists("/tmp/cron-poweroperations.lock")) {
      echo date("Y-m-d H:i:s ") . "PowerOperations: /tmp/cron-poweroperations.lock exists, skipping execution\n";
      return;
    }
    touch("/tmp/cron-poweroperations.lock");
    $this->actionPowerups();
    $this->actionPowerdowns();
    $this->actionOfflines();
    @unlink("/tmp/cron-poweroperations.lock");
  }

  /**
   * Get the ids of the players currently connected to the OpenVPN networks
   * of this server (as registered with vpn/load).
   *
   * @return array<int, int>|null Player ids, or null when no networks are registered for this host (no scoping)
   */
  private function localPlayerIds()
  {
    $server = gethostbyaddr(gethostbyname(gethostname()));
    $pools = Openvpn::find()->where(['server' => $server])->all();
    if (!$pools) {
      if (getenv('DEBUG', true) !== false)
        echo date("Y-m-d H:i:s ") . "No openvpn networks registered for ", $server, " (run vpn/load), processing all players\n";
      return null;
    }
    $q = PlayerLast::find()->select('id')->where(['IS NOT', 'vpn_local_address', null]);
    $or = ['or'];
    foreach ($pools as $pool) {
      $or[] = '(vpn_local_address & ' . (int)$pool->mask . ') = ' . (int)$pool->net;
    }
    return array_map('intval', $q->andWhere($or)->column());
  }

  /**
   * Get the client IPs of an instance and whether it belongs to this server.
   *
   * @param \app\modules\infrastructure\models\TargetInstance|\app\modules\infrastructure\models\TargetInstanceAudit $val
   * @param array<int, int>|null $local Local player ids, null for no scoping
   * @return array{0: bool, 1: array<int, string>} [is local, client IPs]
   */
  private function instanceClients($val, $local)
  {
    $IPs = [];
    $isLocal = ($local === null || in_array((int)$val->player_id, $local, true));
    if ($isLocal && (int)$val->player->last->vpn_local_address !== 0) {
      $IPs[] = long2ip($val->player->last->vpn_local_address);
    }
    if (($val->team_allowed == true || \Yii::$app->sys->team_visible_instances === true) && $val->player->teamPlayer !== null && $val->player->teamPlayer->approved === 1) {
      foreach ($val->player->teamPlayer->team->approvedMembers as $tp) {
        if ($local !== null && !in_array((int)$tp->player_id, $local, true)) continue;
        $isLocal = true;
        if ((int)$tp->player->last->vpn_local_address !== 0) {
          $IPs[] = long2ip($tp->player->last->vpn_local_address);
        }
      }
    }
    return [$isLocal, array_values(array_unique($IPs))];
  }

  public function actionInstancePf($before = 60)
  {
    $action = SELF::ACTION_START;

    $LASTID = intval(@file_get_contents('/tmp/instance-pf.last_id'));
    $t = TargetInstanceAudit::find()->latestPerPlayerInstance();

    if ($LASTID === 0) {
      $t->since($before);
    } else {
      $t->andWhere(['>', 'id', $LASTID]);
    }

    $ACTIONS = [];
    foreach ($t->all() as $val) {
      $ACTION_ID = $val->player_id . '_' . $val->target_id;
      $ACTIONS[$ACTION_ID] = ['op' => $val->op, 'object' => $val];
      $LASTID = $val->id;
    }

    @file_put_contents('/tmp/instance-pf.last_id', $LASTID);

    $local = $this->localPlayerIds();
    foreach ($ACTIONS as $obj) {
      $val = $obj['object'];
      $ips = [];
      if ($val->op === 'i') {
        echo date("Y-m-d H:i:s ") . "Starting ", $val->id, " ", $val->target->name, '_', $val->player_id, "\n";
        $action = SELF::ACTION_START;
      } else if ($val->op === 'd') {
        echo date("Y-m-d H:i:s ") . "Destroying ", $val->id, " ", $val->target->name, '_', $val->player_id, " and its clients.\n";
        $action = SELF::ACTION_DESTROY;
      } else if ($val->op === 'u') {
        echo date("Y-m-d H:i:s ") . "Updating ", $val->id, " ", $val->target->name, '_', $val->player_id, "\n";
        $action = SELF::ACTION_RESTART;
      }

      switch ($action) {
        case SELF::ACTION_START:
        case SELF::ACTION_RESTART:
          list($isLocal, $ips) = $this->instanceClients($val, $local);
          if (!$isLocal) {
            if (getenv('DEBUG', true) !== false)
              echo 'not a local instance, skipping: ', $val->target->name . '_' . $val->player_id, "\n";
            break;
          }
          if ($ips) {
            echo 'Adding ', $val->target->name . '_' . $val->player_id . '_clients', ' IP: ', implode(' ', $ips);
            Pf::add_table_ip($val->target->name . '_' . $val->player_id . '_clients', implode(' ', $ips), true);
          }
          if ($val->ip !== null)
            Pf::add_table_ip($val->target->name . '_' . $val->player_id, long2ip($val->ip), true);
          else echo 'target not booted yet skipping table creation: ', $val->target->name . '_' . $val->player_id, "\n";
          break;
        case SELF::ACTION_EXPIRED:
        case SELF::ACTION_DESTROY:
          Pf::kill_table($val->target->name . '_' . $val->player_id, true);
          Pf::kill_table($val->target->name . '_' . $val->player_id . '_clients', true);
          break;
        default:
          printf("Error: Unknown action\n");
      }
    }
    $this->actionInstancePfTables(true);
  }

  public function actionInstancePfTables($dopf = false, int $server_id = 0)
  {
    $t = TargetInstance::find()->server_assigned($server_id)->active()->orderBy('target_instance.created_at ASC, target_instance.updated_at ASC');

    $local = $this->localPlayerIds();
    foreach ($t->all() as $val) {
      // get target name
      $table = sprintf("%s_%d_clients", $val->target->name, $val->player_id);
      list($isLocal, $IPs) = $this->instanceClients($val, $local);
      if (!$isLocal) continue;

      if ($dopf !== false) {
        if ($IPs === []) {
          Pf::kill_table($table);
        } else {
          Pf::add_table_ip($table, implode(' ', $IPs), true);
        }
      }
    }
  }

  /**
   * Process player private instances
   *
   * This command updates the last updated_at field for active instances
   * and processes instances that are pending action (eg. reboot, destroy, powerup)
   * and updates the PF according to currently online players.
   *
   * @param bool $pfonly Perform PF operations and skip instance docker actions (default: false)
   * @param int $expired_ago Filter instances that have been updated X seconds ago (default: 2400 seconds = 40 minutes)
   * @param int $atOnce Process X instances at once
   * @param array $server_id Comma separated list of server ids to limit operations to (eg. 3,7,12), empty for all servers.
   *                         Each distinct list uses its own lock file so multiple lists can run in parallel.
   *                         Unscoped runs also assign servers to new instances (see actionInstanceServers),
   *                         scoped runs do not and need cron/instance-servers to be run separately.
   * @return int Exit code
   */
  public function actionInstances(bool $pfonly = false, int $expired_ago = 2400, int $atOnce = 0, array $server_id = [])
  {
    $server_id = array_values(array_unique(array_filter(array_map('intval', $server_id))));
    sort($server_id);
    $lock = "/tmp/cron-instances" . ($server_id === [] ? "" : "-" . implode("_", $server_id)) . ".lock";
    if (file_exists($lock)) {
      echo date("Y-m-d H:i:s ") . "Instances: $lock exists, skipping execution\n";
      return;
    }
    touch($lock);
    try {
      if ($pfonly === false) {
        // Schedule for destruction instances that exceed the players' limits
        foreach (TargetInstance::enforceLimits() as $ti) {
          printf("%sScheduling destroy %s for %s, over the allowed instances limit\n", date("Y-m-d H:i:s "), $ti->target->name, $ti->player->username);
        }
      }
      // unscoped runs assign servers to new instances first, scoped runs rely on cron/instance-servers
      if ($server_id === []) $this->actionInstanceServers($expired_ago);
      $action = SELF::ACTION_EXPIRED;
      $t = TargetInstance::find()->pending_action($expired_ago)->server_assigned($server_id)->orderBy('target_instance.created_at ASC, target_instance.updated_at ASC');
      if ($atOnce > 0) $t->limit($atOnce);
      foreach ($t->all() as $val) {
        try {
          if ($val->server === null) {
            // server got removed after selection, nothing to clean up on a docker host
            echo date("Y-m-d H:i:s ") . sprintf("Instances: deleting instance for player %d target %d, server no longer exists\n", $val->player_id, $val->target_id);
            $val->delete();
            continue;
          }
          $ips = [];
          $dc = new DockerContainer($val->target);
          $dc->timeout = ($val->server->timeout ? $val->server->timeout : 10000);
          $dc->labels['player_id'] = (string)$val->player_id;
          $dc->labels['target_id'] = (string)$val->target_id;

          if ($val->target->targetVolumes !== null)
            $dc->targetVolumes = $val->target->targetVolumes;

          if ($val->target->targetVariables !== null) {
            $dc->targetVariables = $val->target->targetVariables;
          }

          // Check If target supports dynamic_treasures
          if ($val->target->dynamic_treasures) {
            // Fetch the encrypted env flag
            $encryptedTreasures = $val->encryptedTreasures;

            // Check existing environment variables for ETSCTF_FLAG keys
            foreach ($dc->targetVariables as $key => $tv) {
              // Replace the old key with the encrypted treasure
              if ($tv->key == 'ETSCTF_FLAG' && array_key_exists('env', $encryptedTreasures['fs'])) {
                $tv->val = str_replace($encryptedTreasures['fs']['env'][0]['src'], $encryptedTreasures['fs']['env'][0]['dest'], $tv->val);
                break;
              }
            }
            $dc->labels['dynamic_treasures'] = "1";
            foreach (str_split(base64_encode(json_encode($encryptedTreasures)), 1024) as $key => $part)
              $dc->labels['treasures_' . $key] = $part;
          }

          $dc->name = $val->name;
          $dc->server = $val->server->connstr;
          $dc->ssl = (bool) $val->server->ssl;
          $dc->net = $val->server->network;

          if ($val->reboot === 2) {
            echo date("Y-m-d H:i:s ") . "Destroying";
            $action = SELF::ACTION_DESTROY;
          } else if ($val->reboot === 1) {
            echo date("Y-m-d H:i:s ") . "Restarting";
            $action = SELF::ACTION_RESTART;
          } else if ($val->ip == null && $val->reboot == 0) {
            echo date("Y-m-d H:i:s ") . "Starting";
            $action = SELF::ACTION_START;
          } else {
            echo date("Y-m-d H:i:s ") . "Expiring";
            $action = SELF::ACTION_EXPIRED;
          }
          printf(" %s for %s (%s) at %s\n", $val->target->name, $val->player->username, $dc->name, $val->server->name);
          switch ($action) {
            case SELF::ACTION_START:
            case SELF::ACTION_RESTART:
              if ($pfonly === false) {
                // pull before removing the running container, a failed pull keeps it up
                $dc->pull();
                try {
                  $dc->destroy();
                } catch (\Throwable $e) {
                }
                $dc->spin();
              }
              if (($val->team_allowed === true || \Yii::$app->sys->team_visible_instances === true) && $val->player->teamPlayer && $val->player->teamPlayer->approved === 1) {
                $ips = $val->player->teamPlayer->team->approvedMemberIPs;
              } else if ((int)$val->player->last->vpn_local_address !== 0) {
                $ips[] = long2ip($val->player->last->vpn_local_address);
              }
              if ($ips != [])
                Pf::add_table_ip($dc->name . '_clients', implode(' ', $ips), true);
              $val->ipoctet = $dc->container->getNetworkSettings()->getNetworks()->{$val->server->network}->getIPAddress();
              Pf::add_table_ip($dc->name, $val->ipoctet, true);
              $val->reboot = 0;
              if ($pfonly === false) {
                $val->updated_at = new \yii\db\Expression('NOW()');
                $val->save();
              }

              break;
            case SELF::ACTION_EXPIRED:
            case SELF::ACTION_DESTROY:
              if ($pfonly === false) {
                try {
                  $dc->destroy();
                } catch (\Throwable $e) {
                }
              }
              Pf::kill_table($dc->name, true);
              Pf::kill_table($dc->name . '_clients', true);
              if ($pfonly === false)
                $val->delete();
              break;
            default:
              printf("Error: Unknown action\n");
          }
        } catch (\Throwable $e) { // an Error on one instance must not abort the run
          if (method_exists($e, 'getErrorResponse'))
            echo "Instances: ", $e->getErrorResponse()->getMessage(), "\n";
          else
            echo "Instances: ", $e->getMessage(), "\n";
          if (getenv('DEBUG', true) !== false)
            \Yii::error($e);
        }
        unset($dc);
        usleep(200);
        \app\services\ServerPublisher::targetUpdated($val->player_id, $val->target_id);
      } // end foreach
      $this->actionInstancePfTables(true);

      if ($pfonly === false) {
        try {
          $t = TargetInstance::find()->active()->withApprovedMemberHeartbeat()->last_updated(round($expired_ago / 2))->server_assigned($server_id);
          foreach ($t->all() as $instance) {
            printf("Updating heartbeat [%d: %s for %d: %s]\n", $instance->target_id, $instance->target->name, $instance->player_id, $instance->player->username);
            $instance->touch('updated_at');
          }
          // Owners connected to the VPN keep their own instances alive (covers solo players)
          $t = TargetInstance::find()->active()->withOwnerHeartbeat()->last_updated(round($expired_ago / 2))->server_assigned($server_id);
          foreach ($t->all() as $instance) {
            if (getenv('DEBUG', true) !== false)
              printf("Updating owner heartbeat [%d: %s for %d: %s]\n", $instance->target_id, $instance->target->name, $instance->player_id, $instance->player->username);
            $instance->touch('updated_at');
          }
        } catch (\Throwable $e) {
          echo "Instrances: Error while touching updated_at. ", $e->getMessage();
        }
      }
    } finally {
      @unlink($lock);
    }
  }

  /**
   * Assign servers to new target instances
   *
   * Instances are created without a server, this is the single place that
   * decides where they will run (using Server::findNextFreeOne()). Unassigned
   * instances that are marked for destroy or have expired never started so
   * they are simply deleted.
   *
   * @param int $expired_ago Seconds since last update after which an instance is considered expired (default: 2400 seconds = 40 minutes)
   * @return int Exit code
   */
  public function actionInstanceServers(int $expired_ago = 2400)
  {
    $lock = "/tmp/cron-instance-servers.lock";
    if (file_exists($lock)) {
      echo date("Y-m-d H:i:s ") . "InstanceServers: $lock exists, skipping execution\n";
      return;
    }
    touch($lock);
    try {
      $t = TargetInstance::find()->pending_action($expired_ago)->andWhere(['target_instance.server_id' => null])->orderBy('target_instance.created_at ASC');
      foreach ($t->all() as $val) {
        try {
          if ($val->reboot === 2) {
            echo date("Y-m-d H:i:s ") . sprintf("InstanceServers: deleting unassigned instance for player %d target %d (destroyed or expired)\n", $val->player_id, $val->target_id);
            $val->delete();
            continue;
          }
          $server = Server::findNextFreeOne();
          if ($server === null) {
            echo date("Y-m-d H:i:s ") . "InstanceServers: no servers available\n";
            break;
          }
          // updateAll to avoid touching updated_at and to not clobber a concurrent shut/delete
          if (TargetInstance::updateAll(['server_id' => $server->id], ['player_id' => $val->player_id, 'target_id' => $val->target_id, 'server_id' => null]) > 0)
            echo date("Y-m-d H:i:s ") . sprintf("InstanceServers: assigned player %d target %d to server %d: %s\n", $val->player_id, $val->target_id, $server->id, $server->name);
        } catch (\Throwable $e) {
          echo "InstanceServers: ", $e->getMessage(), "\n";
          if (getenv('DEBUG', true) !== false)
            \Yii::error($e);
        }
      }
    } finally {
      @unlink($lock);
    }
  }

  /**
   * Check container health status and merge with spin queue
   */
  public function actionHealthcheck($spin = false)
  {
    if (file_exists("/tmp/cron-healthcheck.lock")) {
      echo date("Y-m-d H:i:s ") . "Healthcheck: /tmp/cron-healthcheck.lock exists, skipping execution\n";
      return;
    }
    touch("/tmp/cron-healthcheck.lock");
    try {
      $unhealthy = $this->unhealthy_dockers();

      foreach ($unhealthy as $target) {
        printf("Processing unhealthy [%s] on docker [%s]", $target->name, $target->server);
        if ($target->healthcheck == 0) {
          printf("... skipping by healthcheck flag\n");
          continue;
        }
        echo "\n";
        if ($spin !== false) {
          $target->spin();
          $sh = new SpinHistory;
          $sh->target_id = $target->id;
          $sh->created_at = new \yii\db\Expression('NOW()');
          $sh->updated_at = new \yii\db\Expression('NOW()');
          $sh->player_id = 1;
          $sh->save();
        }
      }
    } catch (\Throwable $e) {
      echo "Healthcheck:", $e->getMessage(), "\n";
    } finally {
      @unlink("/tmp/cron-healthcheck.lock");
    }
  }

  /**
   *  Process Pending Spin Queue entries
   */
  public function actionSpinQueue()
  {
    $transaction = \Yii::$app->db->beginTransaction();
    try {
      $query = SpinQueue::find();
      $instancesOnly = \Yii::$app->sys->instances_only === true;
      foreach ($query->all() as $t) {
        // Instances only mode: on-demand targets are not powered up, drop the request
        if ($instancesOnly && $t->target->ondemand) {
          printf("Dropping queue [%s] by [%s], on-demand disabled (instances_only)\n", $t->target->name, $t->player->username);
          $t->delete();
          continue;
        }
        printf("Processing queue [%s] on docker [%s]", $t->target->name, $t->target->server);
        printf(" by [%s] on %s", $t->player->username, $t->created_at);

        try {
          $t->target->spin();
          if ($t->target->ondemand && $t->target->ondemand->state < 0) {
            $t->target->ondemand->state = 1;
            $t->target->ondemand->heartbeat = new \yii\db\Expression('NOW()');
            $t->target->ondemand->player_id = $t->player_id;
            $t->target->ondemand->save();
            if ($t->target->ip !== null)
              Pf::add_table_ip('heartbeat', $t->target->ipoctet);
            $notifTitle = sprintf("Target [%s] powered up", $t->target->name);
          } else {
            $notifTitle = sprintf("Target [%s] restart request completed", $t->target->name);
          }
          $t->player->notify("info", $notifTitle, sprintf("<p>Target [<b><code>%s</code></b>] got rebooted.<br/>Have fun</p>", $t->target->name));
          \app\services\ServerPublisher::targetUpdated($t->player_id, $t->target_id);
          $t->delete();
          echo " OK\n";
        } catch (\Throwable $ce) {
          printf(" NOT OK (%s)\n", $ce->getMessage());
        }
      }
      $transaction->commit();
    } catch (\Exception $e) {
      echo "Failed to process SpinQueue: [{$e->getMessage()}]\n";
      $transaction->rollBack();
      throw $e;
    } catch (\Throwable $e) {
      $transaction->rollBack();
      throw $e;
    }
  }

  public function actionPowerups()
  {
    try {
      $targets = Target::find()->powerup();
      foreach ($targets->all() as $target) {
        printf("Target %s ", $target->fqdn);
        try {
          if (!$target->ondemand) {
            $ok = $target->spin();
            printf("scheduled for [%s] at %s, spin: %s\n", $target->status, $target->scheduled_at, $ok ? "success" : "fail");
          } else {
            $ok = $target->pull();
            printf("scheduled for [%s] at %s, pull: %s\n", $target->status, $target->scheduled_at, $ok ? "success" : "fail");
          }
          if (!$ok) {
            continue; // keep it scheduled, retried on the next run
          }
          $target->status = 'online';
          $target->scheduled_at = null;
          $target->active = 1;
          $target->save();
        } catch (\Throwable $e) {
          echo "fail. ", $e->getMessage(), "\n";
        }
      }
    } catch (\Throwable $e) {
      echo "Powerups:", $e->getMessage(), "\n";
    }
  }

  public function actionOndemand($host = "/var/run/memcached/memcached.sock", $port = 0)
  {
    try {
      $demands = \app\modules\gameplay\models\TargetOndemand::find()->andWhere(['state' => 1]);
      $memcache = new \Memcached();
      $memcache->addServer($host, $port);
      foreach ($demands->all() as $ondemand) {
        if ($ondemand->target->ip === null)
          continue;
        $val = $memcache->get('target_heartbeat:' . $ondemand->target->ipoctet);
        if ($val !== false)
          $ondemand->touch('heartbeat');
      }
    } catch (\Throwable $e) {
    }
    try {
      $demands = \app\modules\gameplay\models\TargetOndemand::find()
        ->andWhere(
          [
            'and',
            ['state' => 1],
            [
              'OR',
              ['IS', 'heartbeat', new \yii\db\Expression('NULL')],
              ['<=', 'heartbeat', new \yii\db\Expression('NOW() - INTERVAL 1 HOUR')],
            ]
          ]
        );
      // Instances only mode: on-demand support is off, shut every powered up on-demand target
      if (\Yii::$app->sys->instances_only === true)
        $demands = \app\modules\gameplay\models\TargetOndemand::find()->andWhere(['state' => 1]);

      foreach ($demands->all() as $ondemand) {
        printf("Destroying ondemand target %s\n", $ondemand->target->fqdn);
        if (!$ondemand->target->destroy()) {
          printf("Failed to destroy ondemand target %s, will retry\n", $ondemand->target->fqdn);
          continue;
        }
        $ondemand->state = -1;
        $ondemand->heartbeat = null;
        if ($ondemand->target->ip !== null)
          Pf::del_table_ip('heartbeat', $ondemand->target->ipoctet);
        $ondemand->save();
        // refresh the page of the player that powered it up
        \app\services\ServerPublisher::targetUpdated($ondemand->player_id, $ondemand->target_id);
      }
    } catch (\Throwable $e) {
      echo "OnDemand:", $e->getMessage(), "\n";
    }
  }

  public function actionOfflines()
  {
    try {
      $targets = Target::find()->offline();
      foreach ($targets->all() as $target) {
        printf("Target %s ", $target->fqdn);
        printf("scheduled for [%s] at [%s]", $target->status, $target->scheduled_at);
        $requirePF = $target->powerdown();
        printf(", destroyed: %s\n", $requirePF ? "success" : "fail");
      }
    } catch (\Throwable $e) {
      echo "Offlines:", $e->getMessage(), "\n";
    }
  }

  public function actionPowerdowns()
  {
    try {
      $targets = Target::find()->powerdown();
      foreach ($targets->all() as $target) {
        printf("Target %s ", $target->fqdn);
        printf("scheduled for [%s] at [%s]", $target->status, $target->scheduled_at);
        $requirePF = $target->powerdown();
        printf(", destroyed: %s\n", $requirePF ? "success" : "fail");
      }
    } catch (\Throwable $e) {
      echo "Powerdowns:", $e->getMessage(), "\n";
    }
  }

  /**
   * Populate pf related tables and rules for targets
   */
  public function actionPf($load = false, $base = "/etc")
  {
    try {
      $this->active_targets_pf($base);
      $this->match_findings($load, $base);
    } catch (\PDOException | \yii\db\Exception $e) {
      \Yii::error($e->getMessage(), 'cron-pf');
      \Yii::$app->db->close();
      echo "cron/pf: " . $e->getMessage(), "\n";
      throw $e;
    } catch (\Throwable $e) {
      echo "PF: ", $e->getMessage(), "\n";
    }
  }

  /*
   * Generate match rules for target findings and load them
   */
  private function match_findings($load, $base = "/etc")
  {
    $pflogmin = intval(\Yii::$app->sys->pflog_min);
    $pflogmax = intval(\Yii::$app->sys->pflog_max);
    if ($pflogmin === 0)
      $pflogmin = $pflogmax = 1;
    $networks = $rules = $frules = [];
    $targets = Target::find()->active()->online()->poweredup()->all();
    foreach ($targets as $target) {
      foreach ($target->findings as $finding) {
        if ($target->network) {
          $networks[$target->network->codename] = $target->network;
        }
        $frules[] = $finding->matchRule;
      }
    }
    $instances = TargetInstance::find()->active();
    foreach ($instances->all() as $ti)
      foreach ($ti->target->findings as $f) {
        $rules[] = $f->getMatchRule('<' . $ti->name . '_clients>', '<' . $ti->name . '>', $pflogmin, $pflogmax, $ti->player_id);
      }


    Pf::store($base . '/match-findings-pf.conf', ArrayHelper::merge($frules, $rules));

    if ($load)
      Pf::load_anchor_file("offense/findings", "$base/match-findings-pf.conf");
  }

  /*
   * Find and store active targets IP addresses on their PF table
   */
  private function active_targets_pf($base = "/etc")
  {
    $ips = $networks = $rules = $rulestoNet = $rulestoClient = [];
    $targets = Target::find()->active()->online()->poweredup()->orderBy(['ip' => SORT_ASC])->all();
    foreach ($targets as $target) {
      if ($target->ip === null)
        continue;
      if ($target->networkTarget === NULL) {
        $ips[] = $target->ipoctet;
      } else {
        $networks[$target->network->codename][] = $target->ipoctet;
        $rulestoNet[] = Pf::allowToNetwork($target);
        $rulestoClient[] = Pf::allowToClient($target);
      }
    }
    foreach (TargetInstance::find()->active()->all() as $ti) {
      $_nname = $ti->name;
      $networks[$_nname][] = $ti->ipoctet;
      $rulestoNet[] = Pf::allowToNetwork($ti->target, $_nname . '_clients', $_nname);
      $rulestoClient[] = Pf::allowToClient($ti->target, $_nname . '_clients', $_nname);
    }
    // Private network targets, their <name> and <name>_clients tables are
    // populated by private-network/target-ops and the VPN login procedure
    foreach ($this->running_private_network_targets() as $pnt) {
      $_nname = $pnt->privateNetwork->name;
      if (!Pf::valid_table_name($_nname . '_clients')) {
        echo "PF: skipping private network [", $_nname, "], not a valid pf table name\n";
        continue;
      }
      $rulestoNet[] = Pf::allowToNetwork($pnt->target, $_nname . '_clients', $_nname);
      $rulestoClient[] = Pf::allowToClient($pnt->target, $_nname . '_clients', $_nname);
    }
    Pf::store($base . '/targets.conf', $ips);
    Pf::load_table_file('targets', $base . '/targets.conf');
    $rulestoNet = array_unique($rulestoNet, SORT_STRING);
    $rulestoClient = array_unique($rulestoClient, SORT_STRING);
    $rules = array_merge($rulestoNet, $rulestoClient);
    foreach ($networks as $key => $val) {
      Pf::store($base . '/' . $key . '.conf', $val);
      Pf::load_table_file($key, $base . '/' . $key . '.conf');
      $rules[] = sprintf("pass inet proto udp from <%s> to (targets:0) port 53", $key);
    }

    if (Pf::store("$base/targets_networks.conf", $rules))
      Pf::load_anchor_file("networks", "$base/targets_networks.conf");
  }

  /*
   * Return the private network targets that have a running container
   */
  private function running_private_network_targets()
  {
    return PrivateNetworkTarget::find()
      ->joinWith(['privateNetwork'])
      ->with(['target'])
      ->where(['<', 'private_network_target.state', 2])
      ->andWhere(['not', ['private_network_target.server_id' => null]])
      ->andWhere(['not', ['private_network_target.ip' => null]])
      ->andWhere(['>', 'private_network_target.ip', 0])
      ->andWhere(['not', ['private_network.name' => null]])
      ->orderBy(['private_network_target.id' => SORT_ASC])
      ->all();
  }

  /*
   * Return an array of unhealthy containers or null
   */
  private function unhealthy_dockers()
  {
    $unhealthy = [];
    foreach (Target::find()->select(['server'])->distinct()->all() as $target) {
      $docker = $this->docker_connect($target->server);

      $containers = $this->containers_list($docker);
      foreach ($containers as $container) {
        if (strstr($container->getStatus(), 'unhealthy')) {
          $name = str_replace('/', '', $container->getNames()[0]);
          if (($unhealthyTarget = Target::findOne(['name' => $name])) !== NULL) {
            $unhealthy[$name] = $unhealthyTarget;
          } else {
            echo date("Y-m-d H:i:s ") . "Unhealthy container  [$name => {$target->server}] not on our list!!!\n";
          }
        }
      }
    }
    return $unhealthy;
  }

  /**
   * Connect to a docker server API and return docker client object
   */
  private function docker_connect($remote_socket)
  {
    $client = DockerClientFactory::create([
      'remote_socket' => $remote_socket,
      'ssl' => false,
      'timeout' => 5000,
    ]);
    try {
      $docker = Docker::create($client);
    } catch (\Throwable $e) {
      echo "Failed to connect to docker server {$remote_socket}: [{$e->getMessage()}]\n";
      return false;
    }
    return $docker;
  }

  /**
   * Get a list of containers from a connected docker
   */
  private function containers_list($docker)
  {
    if ($docker === false) return [];
    try {
      $containerList = $docker->containerList();
    } catch (\Throwable $e) {
      echo "Failed to get container list: [{$e->getMessage()}]\n";
      return [];
    }
    return $containerList;
  }
}
