<?php

namespace app\commands;

use yii\console\Controller;
use Docker\DockerClientFactory;
use app\modules\gameplay\models\Target;
use Docker\Docker;
use app\modules\infrastructure\models\TargetInstance;
use app\modules\infrastructure\models\Server;
use app\modules\infrastructure\models\DockerContainer;
use app\components\Pf;

class TargetController extends Controller
{

  /*
   * Destroy a docker container for the given $target_id
   * @param int $target_id.
   */
  public function actionDestroy($target_id)
  {
    if (($target = Target::findOne($target_id)) === null) {
      $this->stderr("Target $target_id not found\n");
      return \yii\console\ExitCode::DATAERR;
    }
    printf("Destroying target %s from %s: %s\n", $target->name, $target->server, $target->destroy() ? "success" : "fail");
  }

  /*
   * Spin target or targets.
   * This will try to spin the target even if it is not active
   * @param string $target.
   */
  public function actionSpin($target = false)
  {
    $query = Target::find();

    if ($target !== false) {
      $query->andFilterWhere([
        'id' => intval($target),
      ]);
    }

    foreach ($query->all() as $t) {
      if ($t->ondemand === null || $t->ondemand->state === 1 || $target !== false) {
        echo "Restarting: ", $t->fqdn, " / ", $t->ipoctet;
        try {
          $t->spin();
          echo " OK\n";
        } catch (\Throwable $ce) {
          printf(" NOT OK (%s)\n", $ce->getMessage());
        }
      }
    }
  }

  /**
   *  Pull target/targets images on each of their docker servers
   */
  public function actionPull($target = false)
  {
    $query = Target::find();

    if ($target !== false) {
      $query->andFilterWhere([
        'id' => $target,
      ]);
    }

    foreach ($query->all() as $t) {
      echo "Pulling: ", $t->fqdn, " / ", $t->ipoctet;
      try {
        $t->pull();
        echo " OK\n";
      } catch (\Throwable $ce) {
        printf(" NOT OK (%s)\n", $ce->getMessage());
      }
    }
  }

  /**
   *  Pull target images on all docker servers
   */
  public function actionPullServers($target = false)
  {
    $query = Target::find()->where(['instance_allowed'=>1]);

    if ($target !== false) {
      $query->andFilterWhere([
        'id' => $target,
      ]);
    }

    foreach ($query->all() as $t) {
      foreach (Server::find()->all() as $s) {
        echo "Pulling: ", $t->image, " at ", $s->name," ",$s->connstr;
        $t->server=$s->connstr;
        try {
          if(!$t->pull())
            throw new \Exception('Failed to pull');
          echo " OK\n";
        } catch (\Throwable $ce) {
          printf(" NOT OK (%s)\n", $ce->getMessage());
        }
      }
    }
  }

  /**
   * Restart targets that are running for more than uptime minutes
   * Default value: 24 hours
   * @param int $uptime The container uptime to restart
   * @param int $limit The number of containers to restart
   */
  public function actionRestart($uptime = 1440, $limit = 1)
  {
    foreach (Target::find()->select(['server'])->distinct()->all() as $master) {
      if ($master->server == null) continue;
      $client = DockerClientFactory::create([
        'remote_socket' => $master->server,
        'ssl' => false,
      ]);
      $docker = Docker::create($client);
      $containers = $docker->containerList();
      $processed = 0;
      foreach ($containers as $container) {
        if ($processed >= $limit)
          break;
        $created = $container->getCreated();
        if ($created <= (time() - intval($uptime * 60))) {
          $name = str_replace('/', '', $container->getNames()[0]);
          // only shared targets that live on this server count towards the limit,
          // instances and foreign containers are skipped
          $d = Target::findOne(['name' => $name, 'server' => $master->server]);
          if ($d) {
            printf("Restarting %s/%s [%s]\n", $master->server, $d->name, \Yii::$app->formatter->asRelativeTime($created));
            try {
              $d->spin();
            } catch (\Throwable $e) {
              printf("Failed to restart %s: %s\n", $d->name, $e->getMessage());
            }
            $processed++;
          }
        }
      }
    } // end docker servers
  }

  public function actionDestroyInstances($id = false, $dopf = false)
  {
    $t = TargetInstance::find();
    if (boolval($id) !== false)
      $t->where(['=', 'target_id', $id]);
    foreach ($t->all() as $val) {
      $dc = new DockerContainer($val->target);
      $dc->name = $val->name;
      if ($val->server !== null) {
        $dc->server = $val->server->connstr;
        $dc->ssl = (bool) $val->server->ssl;
      }
      printf(" %s for %s (%s)\n", $val->target->name, $val->player->username, $dc->name);
      try {
        if ($val->ip !== null && $val->server !== null) {
          // ignore errors of destroy
          try {
            $dc->destroy();
          } catch (\Throwable $e) {
          }
        }
        try {
          if ($dopf !== false) {
            Pf::kill_table($dc->name, true);
            Pf::kill_table($dc->name . '_clients', true);
          }
        } catch (\Throwable $e) {
        }
        $val->delete();
      } catch (\Throwable $e) {
        if (method_exists($e, 'getErrorResponse'))
          echo $e->getErrorResponse()->getMessage(), "\n";
        else
          echo $e->getMessage(), "\n";
      }
    }
  }

  public function actionDestroyOndemand($id = false, $dopf = false)
  {
    try {
      $demands = \app\modules\gameplay\models\TargetOndemand::find();
      if (boolval($id) !== false) {
        $demands->where(['target_id' => $id]);
      } else {
        $demands->andWhere(['state' => 1]);
      }

      foreach ($demands->all() as $ondemand) {
        printf("Destroying ondemand target %s\n", $ondemand->target->fqdn);
        try {
          $destroyed = $ondemand->target->destroy();
        } catch (\Throwable $e) {
          $destroyed = false;
        }
        if (!$destroyed) {
          printf("Failed to destroy ondemand target %s\n", $ondemand->target->fqdn);
          continue;
        }
        $ondemand->state = -1;
        $ondemand->heartbeat = null;
        if ($dopf !== false && $ondemand->target->ip !== null)
          Pf::del_table_ip('heartbeat', $ondemand->target->ipoctet);
        $ondemand->save();
        // refresh the page of the player that powered it up
        \app\services\ServerPublisher::targetUpdated($ondemand->player_id, $ondemand->target_id);
      }
    } catch (\Throwable $e) {
      echo "OnDemand:", $e->getMessage(), "\n";
    }
  }
}
