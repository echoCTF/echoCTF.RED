<?php

namespace app\modules\infrastructure\controllers;

use Yii;
use app\modules\infrastructure\models\Server;
use app\modules\infrastructure\models\ServerSearch;
use app\modules\infrastructure\models\DockerContainer;
use yii\web\Controller;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;

/**
 * ServerController implements the CRUD actions for Server model.
 */
class ServerController extends \app\components\BaseController
{
    /**
     * {@inheritdoc}
     */
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), ['rules'=>[
      'class' => 'yii\filters\AjaxFilter',
      'only' => ['ajax-search']
    ], 'verbs' => ['actions' => ['pull' => ['POST']]],]);
  }

    /**
     * Lists all Server models.
     * @return mixed
     */
  public function actionIndex()
  {
      $searchModel = new ServerSearch();
      $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

      return $this->render('index', [
          'searchModel' => $searchModel,
          'dataProvider' => $dataProvider,
      ]);
  }

    /**
     * Displays a single Server model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
  public function actionView($id)
  {
      $model = $this->findModel($id);
      $disk = [];
      $info = [];
      $error = null;
      if ($model->service === 'docker') {
        try {
          [$disk, $info] = $this->usageRows($model);
        } catch (\Throwable $e) {
          $error = $e->getMessage();
        }
      }
      return $this->render('view', [
          'model' => $model,
          'disk' => $disk,
          'info' => $info,
          'error' => $error,
      ]);
  }

    /**
     * Creates a new Server model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
  public function actionCreate()
  {
      $model = new Server();

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
        return $this->redirect(['view', 'id' => $model->id]);
    }

      return $this->render('create', [
          'model' => $model,
      ]);
  }

    /**
     * Updates an existing Server model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
  public function actionUpdate($id)
  {
      $model = $this->findModel($id);

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
        return $this->redirect(['view', 'id' => $model->id]);
    }

      return $this->render('update', [
          'model' => $model,
      ]);
  }

    /**
     * Deletes an existing Server model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
  public function actionDelete($id)
  {
      $this->findModel($id)->delete();

      return $this->redirect(['index']);
  }

  /**
   * Returns the containers of the docker server for the containers tab.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionContainers($id)
  {
    $model = $this->findDockerModel($id);
    $containers = [];
    $error = null;
    try {
      $containers = $this->containerRows($model);
    } catch (\Throwable $e) {
      $error = $e->getMessage();
    }
    return Json::encode(trim($this->renderAjax('view/_containers', [
      'containers' => $containers,
      'error' => $error,
    ])));
  }

  /**
   * Returns the images of the docker server for the images tab.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionImages($id)
  {
    $model = $this->findDockerModel($id);
    $images = [];
    $error = null;
    try {
      $images = $this->imageRows($model);
    } catch (\Throwable $e) {
      $error = $e->getMessage();
    }
    return Json::encode(trim($this->renderAjax('view/_images', [
      'model' => $model,
      'images' => $images,
      'error' => $error,
    ])));
  }

  /**
   * Pulls an image on the docker server.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionPull($id)
  {
    $model = $this->findDockerModel($id);
    $image = trim((string) Yii::$app->request->post('image'));
    if (!preg_match('#^[A-Za-z0-9][A-Za-z0-9._/:@-]*$#', $image)) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Invalid image name.'));
      return $this->redirect(['view', 'id' => $model->id]);
    }
    // an image without a tag would pull every tag of it
    if (strpos(basename($image), ':') === false) {
      $image .= ':latest';
    }
    try {
      $dc = $this->dockerFor($model, $image);
      try {
        $dc->pull();
      } finally {
        $dc->disconnectApi();
      }
      Yii::$app->session->setFlash('success', Yii::t('app', 'Pulled the image {image}.', ['image' => Html::encode($image)]));
    } catch (\Throwable $e) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to pull the image. <b>{exception}</b>', ['exception' => Html::encode($e->getMessage())]));
    }
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * @param Server $server
   * @return array name, image, state and status of every container of the server
   */
  protected function containerRows(Server $server): array
  {
    $dc = $this->dockerFor($server);
    try {
      $rows = [];
      foreach ($dc->docker->containerList(['all' => true]) ?? [] as $c) {
        $rows[] = [
          'name' => ltrim(implode(', ', $c->getNames() ?? []), '/'),
          'image' => $c->getImage(),
          'state' => $c->getState(),
          'status' => $c->getStatus(),
        ];
      }
      return $rows;
    } finally {
      $dc->disconnectApi();
    }
  }

  /**
   * @param Server $server
   * @return array tags, size and created of every image of the server
   */
  protected function imageRows(Server $server): array
  {
    $dc = $this->dockerFor($server);
    try {
      $rows = [];
      foreach ($dc->docker->imageList() ?? [] as $i) {
        $rows[] = [
          'tags' => implode(', ', array_diff($i->getRepoTags() ?? [], ['<none>:<none>'])) ?: '<none>',
          'size' => $i->getSize(),
          'created' => $i->getCreated(),
        ];
      }
      return $rows;
    } finally {
      $dc->disconnectApi();
    }
  }

  /**
   * The same figures as `docker system df`, plus the host and docker details of the docker info call.
   * @param Server $server
   * @return array [disk rows (type, total, active, size), info (host, docker, counts, warnings)]
   */
  protected function usageRows(Server $server): array
  {
    $dc = $this->dockerFor($server);
    try {
      $df = $dc->docker->systemDataUsage();
      $images = $df->getImages() ?? [];
      $containers = $df->getContainers() ?? [];
      $volumes = $df->getVolumes() ?? [];
      $cache = $df->getBuildCache() ?? [];
      $disk = [
        [
          'type' => Yii::t('app', 'Images'),
          'total' => count($images),
          'active' => count(array_filter($images, fn($i) => (int) $i->getContainers() > 0)),
          'size' => $df->getLayersSize(),
        ],
        [
          'type' => Yii::t('app', 'Containers'),
          'total' => count($containers),
          'active' => count(array_filter($containers, fn($c) => $c->getState() === 'running')),
          'size' => array_sum(array_map(fn($c) => max(0, (int) $c->getSizeRw()), $containers)),
        ],
        [
          'type' => Yii::t('app', 'Volumes'),
          'total' => count($volumes),
          'active' => count(array_filter($volumes, fn($v) => (int) $v->getUsageData()?->getRefCount() > 0)),
          'size' => array_sum(array_map(fn($v) => max(0, (int) $v->getUsageData()?->getSize()), $volumes)),
        ],
        [
          'type' => Yii::t('app', 'Build cache'),
          'total' => count($cache),
          'active' => count(array_filter($cache, fn($b) => $b->getInUse() === true)),
          'size' => array_sum(array_map(fn($b) => max(0, (int) $b->getSize()), $cache)),
        ],
      ];
      $sys = $dc->docker->systemInfo();
      $info = [
        'host' => [
          'Hostname' => $sys->getName(),
          'OS' => trim($sys->getOperatingSystem() . ' ' . $sys->getOSVersion()),
          'Kernel' => $sys->getKernelVersion(),
          'Architecture' => $sys->getArchitecture(),
          'CPUs' => $sys->getNCPU(),
          'Memory' => $sys->getMemTotal(),
          'Host time' => $sys->getSystemTime(),
        ],
        'docker' => [
          'Server version' => $sys->getServerVersion(),
          'Storage driver' => $sys->getDriver(),
          'Root directory' => $sys->getDockerRootDir(),
          'Cgroup version' => $sys->getCgroupVersion(),
          'Logging driver' => $sys->getLoggingDriver(),
          'Default runtime' => $sys->getDefaultRuntime(),
          'Live restore' => $sys->getLiveRestoreEnabled(),
        ],
        'counts' => [
          'Containers running' => $sys->getContainersRunning(),
          'Containers paused' => $sys->getContainersPaused(),
          'Containers stopped' => $sys->getContainersStopped(),
          'Images' => $sys->getImages(),
        ],
        'warnings' => $sys->getWarnings() ?? [],
      ];
      return [$disk, $info];
    } finally {
      $dc->disconnectApi();
    }
  }

  /**
   * Connects to the docker API of a server.
   * @param Server $server
   * @param string|null $image image to pull, when pulling
   * @return DockerContainer
   */
  protected function dockerFor(Server $server, ?string $image = null): DockerContainer
  {
    $dc = new DockerContainer(['server' => $server->connstr, 'ssl' => $server->ssl, 'timeout' => $server->timeout, 'image' => $image]);
    $dc->connectAPI();
    return $dc;
  }

    /**
     * Finds the Server model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Server the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
  protected function findModel($id)
  {
    if (($model = Server::findOne($id)) !== null) {
        return $model;
    }

      throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }

  /**
   * Finds the Server model of a docker server.
   * @param integer $id
   * @return Server the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   * @throws BadRequestHttpException if the server is not a docker server
   */
  protected function findDockerModel($id)
  {
    $model = $this->findModel($id);
    if ($model->service !== 'docker') {
      throw new BadRequestHttpException(Yii::t('app', 'The server is not a docker server.'));
    }
    return $model;
  }

  public function actionAjaxSearch($term)
  {
      \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
      $results=[];
    if (Yii::$app->request->isAjax) {
        $tmpres=Server::find()
                ->where(['id'=>$term])
                ->orWhere(['like','name',$term])
                ->orWhere(['like','INET_NTOA(ip)',$term])
                ->all();
      foreach ($tmpres as $res) {
        $results[]=[
          'id'=>$res->id,
          'label'=>sprintf('(id: %d) %s', $res->id, $res->name),
        ];
      }
    }
      return $results;
  }
}
