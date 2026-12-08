<?php

namespace app\modules\infrastructure\controllers;

use Yii;
use app\modules\gameplay\models\Target;
use app\modules\gameplay\models\TargetSearch;
use app\modules\infrastructure\models\TargetExecCommandForm;
use app\modules\infrastructure\models\TargetInstanceSearch;
use app\modules\infrastructure\models\NetworkTargetScheduleSearch;
use app\modules\activity\models\TargetPlayerState;
use app\modules\activity\models\Headshot;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use Docker\DockerClientFactory;
use Docker\Docker;
use Docker\API\Model\ContainersIdExecPostBody;
use Docker\API\Model\ExecIdStartPostBody;
use Http\Client\Socket\Exception\ConnectionException;
use yii\data\ArrayDataProvider;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use app\modules\activity\models\HeadshotSearch;
use app\modules\gameplay\models\TreasureSearch;
use app\modules\gameplay\models\FindingSearch;
use app\modules\activity\models\WriteupSearch;
use app\modules\activity\models\PlayerTargetHelpSearch;
use yii\db\Query;

/**
 * TargetController implements the CRUD actions for Target model.
 */
class TargetController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'rules' => [
        'class' => 'yii\filters\AjaxFilter',
        'only' => ['ajax-search']
      ],
      'verbs' => [
        'class' => VerbFilter::class,
        'actions' => [
          'destroy' => ['POST'],
          'spin' => ['POST'],
          'pull' => ['POST'],
          'spin-filtered' => ['POST'],
          'pull-filtered' => ['POST'],
          'delete-filtered' => ['POST'],
          'activate-filtered' => ['POST'],
        ],
      ],
    ]);
  }

  /**
   * Lists all Target models.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new TargetSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }
  public function actionDockerCompose()
  {
    $searchModel = new TargetSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    $dataProvider->pagination = false;
    return $this->renderPartial('docker-compose', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Lists all Target Statuses.
   * @return mixed
   */
  public function actionStatus()
  {
    $dataProvider = new ArrayDataProvider([
      'allModels' => $this->docker_statuses(),
    ]);
    return $this->render('status', [
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Lists all Target Statistics.
   * @return mixed
   */
  public function actionStatistics()
  {
    $stats = Yii::$app->db->createCommand('
      select t1.id,t1.name,t1.difficulty,
        coalesce(st.startedBy,0) as "startedBy",
        coalesce(hs.solvedBy,0) as "solvedBy",
        FORMAT(coalesce(hs.solvedBy,0)*100/nullif(st.startedBy,0),2) as "solvedPct",
        hs.fastestSolve as "fastestSolve",
        hs.avgSolve as "avgSolve"
      from target as t1
      left join (
        select ft.target_id, count(distinct s.player_id) as startedBy
        from stream as s
        join (
          select id, target_id, "finding" as model from finding
          union all
          select id, target_id, "treasure" as model from treasure
        ) as ft on ft.model=s.model and ft.id=s.model_id
        group by ft.target_id
      ) as st on st.target_id=t1.id
      left join (
        select target_id, count(distinct player_id) as solvedBy, min(timer) as fastestSolve, avg(timer) as avgSolve
        from headshot
        group by target_id
      ) as hs on hs.target_id=t1.id
    ')->queryAll();

    // median and typical range (25th to 75th percentile) of the solve times, for the targets with at least 3 solves
    // that have a timer and are not by players that asked for help on the target
    $ranges = ArrayHelper::index(Yii::$app->db->createCommand('
      select distinct target_id, p25, p50, p75 from (
        select h.target_id,
          PERCENTILE_CONT(0.25) WITHIN GROUP (ORDER BY h.timer) OVER (PARTITION BY h.target_id) as p25,
          PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY h.timer) OVER (PARTITION BY h.target_id) as p50,
          PERCENTILE_CONT(0.75) WITHIN GROUP (ORDER BY h.timer) OVER (PARTITION BY h.target_id) as p75,
          COUNT(*) OVER (PARTITION BY h.target_id) as n
        from headshot as h
        left join player_target_help as pth on pth.player_id=h.player_id and pth.target_id=h.target_id
        where h.timer>0 and pth.player_id is null
      ) as r where n>=3
    ')->cache(60)->queryAll(), 'target_id');
    foreach ($stats as &$row) {
      $row['medianSolve'] = $ranges[$row['id']]['p50'] ?? null;
      $row['p25Solve'] = $ranges[$row['id']]['p25'] ?? null;
      $row['p75Solve'] = $ranges[$row['id']]['p75'] ?? null;
    }
    unset($row);

    $dataProvider = new ArrayDataProvider([
      'allModels' => $stats,
      'sort' => [
        'attributes' => ['name', 'difficulty', 'startedBy', 'solvedBy', 'solvedPct', 'fastestSolve', 'avgSolve', 'medianSolve'],
      ],
    ]);
    return $this->render('stats', [
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Generate a single Target build files.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionGenerate($id)
  {
    return $this->render('generate', [
      'model' => $this->findModel($id),
    ]);
  }


  /**
   * Displays a single Target model.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    return $this->render('view', [
      'model' => $this->findModel($id),
    ]);
  }

  /**
   * Displays full details about a target on a single page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionFullView($id)
  {
    $model = $this->findModel($id);
    return $this->render('full-view', [
      'model' => $model,
    ]);
  }

  /**
   * Displays a Target container logs.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionLogs($id)
  {
    $target = $this->findModel($id);
    try {
      if (($docker = $target->connectAPI()) === false) {
        throw new \yii\base\UserException(Yii::t('app', 'Failed to connect to the docker API'));
      }
      // Read the logs over the plain logs endpoint, attaching over a websocket
      // fails on current docker versions
      $logs = \app\modules\infrastructure\models\DockerContainer::fetchLogs($docker, $target->name);
    } catch (\Throwable $e) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to fetch logs. <b>{exception}</b>', ['exception' => Html::encode($e->getMessage())]));
      return $this->redirect(['view', 'id' => $target->id]);
    }
    return $this->render('logs', [
      'logs' => $logs,
      'model' => $target,
    ]);
  }

  /**
   * Executes a command on a running Target container.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionExec($id)
  {
    $target = $this->findModel($id);
    $form = new TargetExecCommandForm();
    $stdoutText = '';
    $stderrText = '';
    if ($form->load(Yii::$app->request->post()) && $form->validate()) {
      try {
        if (($docker = $target->connectAPI()) === false) {
          throw new \yii\base\UserException(Yii::t('app', 'Failed to connect to the docker API'));
        }
        $execConfig = new ContainersIdExecPostBody();
        $execConfig->setTty($form->tty);
        $execConfig->setAttachStdout($form->stdout);
        $execConfig->setAttachStderr($form->stderr);

        $execConfig->setCmd($form->commandArray);
        $cexec = $docker->containerExec($target->name, $execConfig);
        $execid = $cexec->getId();
        $execStartConfig = new ExecIdStartPostBody();
        $execStartConfig->setDetach(false);

        // Execute the command
        $stream = $docker->execStart($execid, $execStartConfig);

        // To see the output stream of the 'exec' command
        $stream->onStdout(function ($stdout) use (&$stdoutText) {
          $stdoutText .= $stdout;
        });

        $stream->onStderr(function ($stderr) use (&$stderrText) {
          $stderrText .= $stderr;
        });

        $stream->wait();
      } catch (\Throwable $e) {
        Yii::$app->session->setFlash('error', Html::encode($e->getMessage()));
      }
    } else {
      $form->tty = true;
      $form->stdout = true;
    }
    return $this->render('exec', [
      'formModel' => $form,
      'stdout' => $stdoutText,
      'stderr' => $stderrText,
      'model' => $target,
    ]);
  }

  /**
   * Creates a new Target model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return mixed
   */
  public function actionCreate()
  {
    $model = new Target();

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing Target model.
   * If update is successful, the browser will be redirected to the 'view' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);
    $modelOrig = $this->findModel($id);
    $msg = Yii::t('app', 'Target updated successfully');
    if ($model->load(Yii::$app->request->post()) && $model->validate()) {
      if ($model->save()) {
        // if the target has changed server or container name destroy the old one, only once the
        // new settings are stored so a failed save leaves the target running
        if ($modelOrig->server != $model->server || $modelOrig->name != $model->name || array_key_exists('destroy', Yii::$app->request->post())) {
          $modelOrig->destroy();
          $msg = Yii::t('app', 'Target destroyed and updated successfully');
        }
        if (array_key_exists('notify', Yii::$app->request->post())) {
          //foreach player with progress and not headshot
          $subQuery = (new Query())
            ->select('player_id')
            ->from(Headshot::tableName())
            ->where(['target_id' => $id]);
          $players = TargetPlayerState::find()
            ->select('player_id')
            ->distinct()
            ->where(['target_player_state.id' => $id])
            ->andWhere(['not in', 'player_id', $subQuery])
            ->joinWith(['player' => function ($query) {
              $query->andWhere(['status' => 10]);
            }])
            ->all();

          foreach ($players as $r) {
            $r->player->notify('swal:warning', Yii::t('app', 'Target [<code>{target}</code>] updated', ['target' => $model->name]), Yii::t('app', 'The target (<kbd>{target}</kbd>), you had progress on got updated. Feel free to check it out!', ['target' => $model->name]));
          }
        }
        Yii::$app->session->setFlash('success', $msg);
        return $this->redirect(['view', 'id' => $model->id]);
      }
      Yii::$app->session->setFlash('error', Yii::t('app', 'Target failed to be updated [{errors}]', ['errors' => Html::encode(implode(', ', $model->getErrorSummary(true)))]));
    }

    return $this->render('update', [
      'model' => $model,
    ]);
  }

  /**
   * Deletes an existing Target model.
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {
    $model = $this->findModel($id);
    $model->destroy();
    if ($model->delete()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Target removed...'));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to remove target...'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Deletes Target model matching search criteria.
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDeleteFiltered()
  {
    $searchModel = new TargetSearch();
    $query = $searchModel->search(['TargetSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    if (intval($query->count) === intval(Target::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to delete all the records.'));
      return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
      //return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      $models = $query->getModels();
      foreach ($models as $q) {
        $q->delete();
      }
      $trans->commit();
      // remove the containers only once the records are really gone
      foreach ($models as $q) {
        $q->destroy();
      }
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Targets deleted', ['counter' => intval($counter)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete targets'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Pulls Target images for models matching search criteria.
   * If pull is successful, the browser will be redirected to the 'index' page.
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionPullFiltered()
  {
    $searchModel = new TargetSearch();
    $query = $searchModel->search(['TargetSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    $failed = $this->eachTarget($query->getModels(), 'pull');
    Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Target images pulled', ['counter' => intval($query->count) - count($failed)]));
    $this->flashFailed($failed, Yii::t('app', 'Failed to pull targets'));
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Deletes Target model matching search criteria.
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionActivateFiltered()
  {
    $searchModel = new TargetSearch();
    $query = $searchModel->search(['TargetSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      foreach ($query->getModels() as $q) {
        $q->active = 1;
        if (!$q->save(false, ['active'])) {
          throw new \yii\base\UserException('Failed to activate ' . $q->name);
        }
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Targets activated', ['counter' => intval($counter)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to activate targets'));
    }
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Spins Targets for models matching search criteria.
   * If spin is successful, the browser will be redirected to the 'index' page.
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionSpinFiltered()
  {
    $searchModel = new TargetSearch();
    $query = $searchModel->search(['TargetSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    $failed = $this->eachTarget($query->getModels(), 'spin');
    Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Targets spun', ['counter' => intval($query->count) - count($failed)]));
    $this->flashFailed($failed, Yii::t('app', 'Failed to spin targets'));
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }


  /**
   * Destroys the Container of an existing Target model.
   * If destruction is successful, the browser will be redirected to the 'index' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDestroy($id)
  {
    $model = $this->findModel($id);
    if ($model->destroy()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Container destroyed from docker server [<code>{server}</code>]', ['server' => Html::encode($model->server)]));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to destroy container from docker server [<code>{server}</code>]', ['server' => Html::encode($model->server)]));
    }

    return $this->goBack(Yii::$app->request->referrer);
  }

  /**
   * Spin an existing Target model.
   * If spin is successful, the browser will be redirected to the 'index' page.
   * @param mixed $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionSpin($id)
  {
    try {
      if ($id === 'all') {
        if (($failed = $this->eachTarget(Target::find()->all(), 'spin')) === []) {
          \Yii::$app->getSession()->setFlash('success', Yii::t('app', 'Containers successfully restarted'));
        }
        $this->flashFailed($failed, Yii::t('app', 'Failed to restart container.'));
      } else {
        $this->findModel($id)->spin();
        \Yii::$app->getSession()->setFlash('success', Yii::t('app', 'Container successfully restarted'));
      }
    } catch (\Throwable $e) {
      \Yii::$app->getSession()->setFlash('error', Yii::t('app', 'Failed to restart container. {exception}', ['exception' => Html::encode($e->getMessage())]));
    }
    return $this->goBack(Yii::$app->request->referrer);
  }

  /**
   * Pull an image based of existing Target model.
   * If pull is successful, the browser will be redirected to the 'index' page.
   * @param mixed $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionPull($id)
  {
    if ($id === 'all') {
      if (($failed = $this->eachTarget(Target::find()->all(), 'pull')) === []) {
        \Yii::$app->getSession()->setFlash('success', Yii::t('app', 'Images pulled successfully'));
      }
      $this->flashFailed($failed, Yii::t('app', 'Failed to pull container image'));
      return $this->redirect(['index']);
    } else {
      if ($this->findModel($id)->pull()) {
        \Yii::$app->getSession()->setFlash('success', Yii::t('app', 'Image successfully pulled'));
      } else {
        \Yii::$app->getSession()->setFlash('error', Yii::t('app', 'Failed to pull container image'));
      }
      return $this->goBack(Yii::$app->request->referrer);
    }
  }

  /**
   * Return players progress for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionPlayerProgress($id)
  {
    $target = $this->findModel($id);
    $searchModel = new \app\modules\activity\models\TargetPlayerStateSearch();
    $searchModel->id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_player_progress', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return headshots for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionHeadshots($id)
  {
    $target = $this->findModel($id);
    $searchModel = new HeadshotSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_headshots', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return Treasures for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionTreasures($id)
  {
    $target = $this->findModel($id);
    $searchModel = new TreasureSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_treasures', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return Findings for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionFindings($id)
  {
    $target = $this->findModel($id);
    $searchModel = new FindingSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_findings', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return Instances for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionInstances($id)
  {
    $target = $this->findModel($id);
    $searchModel = new TargetInstanceSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_target_instances-tab', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return Instances for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionNetworkSchedule($id)
  {
    $target = $this->findModel($id);
    $searchModel = new NetworkTargetScheduleSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_network-schedule-tab', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return submitted writeups for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionWriteups($id)
  {
    $target = $this->findModel($id);
    $searchModel = new WriteupSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return Json::encode(trim($this->renderAjax('full-view/_writeups', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return Activated Writeups for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionActivatedWriteups($id)
  {
    $target = $this->findModel($id);
    $searchModel = new PlayerTargetHelpSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    $dataProvider->setSort([
      'defaultOrder' => ['created_at' => SORT_DESC, 'target_id' => SORT_ASC],
      'attributes' => array_merge(
          $dataProvider->getSort()->attributes,
          [
          'username' => [
            'asc' => ['player.username' => SORT_ASC],
            'desc' => ['player.username' => SORT_DESC],
          ],
          'target_name' => [
            'asc' => ['target.name' => SORT_ASC],
            'desc' => ['target.name' => SORT_DESC],
          ],
          'created_at' => [
            'asc' =>  ['player_target_help.created_at' => SORT_ASC],
            'desc' => ['player_target_help.created_at' => SORT_DESC],
          ],
          ]
      ),
    ]);
    return Json::encode(trim($this->renderAjax('full-view/_activated_writeups', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return Spin history for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionSpinHistory($id)
  {
    $target = $this->findModel($id);
    $searchModel = new \app\modules\activity\models\SpinHistorySearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    $dataProvider->sort->defaultOrder = ['created_at' => SORT_DESC];

    return Json::encode(trim($this->renderAjax('full-view/_spin_history', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Return latest stream activity for a given target
   * @param string $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionStreamActivity($id)
  {
    $target = $this->findModel($id);
    $searchModel = new \app\modules\activity\models\StreamSearch();
    $searchModel->target_id = $target->id;
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    $dataProvider->pagination->pageSize = 100;

    return Json::encode(trim($this->renderAjax('full-view/_stream_activity', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel
    ])));
  }

  /**
   * Call $method (spin or pull) on every target, a failure does not stop the
   * others.
   * @param Target[] $targets
   * @param string $method
   * @return string[] names of the targets that failed
   */
  protected function eachTarget(array $targets, string $method): array
  {
    $failed = [];
    foreach ($targets as $target) {
      try {
        if ($target->$method() === false) {
          $failed[] = $target->name;
        }
      } catch (\Throwable $e) {
        Yii::warning(sprintf('%s %s: %s', $method, $target->name, $e->getMessage()), 'docker');
        $failed[] = $target->name;
      }
    }
    return $failed;
  }

  protected function flashFailed(array $failed, string $message)
  {
    if ($failed !== []) {
      Yii::$app->session->setFlash('error', $message . ' ' . Html::encode(implode(', ', $failed)));
    }
  }

  /**
   * Finds the Target model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param integer $id
   * @return Target the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = Target::findOne($id)) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }

  /*
     * Return an array of docker container statuses or null
     */
  private function docker_statuses()
  {
    $containers = [];
    foreach (Target::find()->select(['server'])->distinct()->all() as $target) {
      if ($target->server[0] === '/') {
        $client = DockerClientFactory::create([
          'ssl' => false,
        ]);
      } else {
        $client = DockerClientFactory::create([
          'remote_socket' => $target->server,
          'ssl' => false,
        ]);
      }

      try {
        $docker = Docker::create($client);
        $tmp = $docker->containerList(['all' => true]);
      } catch (\Throwable $e) {
        continue;
      }
      $containers = array_merge($containers, $tmp);
    }
    return $containers;
  }

  public function actionAjaxSearch($term, $load = false, $instance_allowed = null, $active = null)
  {
    \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
    $results = [];
    if (Yii::$app->request->isAjax) {
      $pq = Target::find()->select(['id', 'name', 'ip']);
      if ($load === false) {
        $pq->where(['or', ['like', 'name', $term . '%', false], ['LIKE', 'INET_NTOA(ip)', $term . '%', false]]);
        if ($instance_allowed !== null) {
          $pq->andWhere(['instance_allowed' => (int)$instance_allowed]);
        }
        if ($active !== null) {
          $pq->andWhere(['active' => (int)$active]);
        }
      } else {
        $pq->where(['=', 'id', $term]);
      }
      $results = array_values(ArrayHelper::map(
          $pq->all(),
          'id',
          function ($model) {
            return [
              'id' => $model->id,
              'label' => sprintf('(id: %d / %s) %s%s', $model->id, $model->ipoctet, $model->name, ($model->network !== null ? " [{$model->network->name}]" : '')),
            ];
          }
      ));
    }
    return $results;
  }
}
