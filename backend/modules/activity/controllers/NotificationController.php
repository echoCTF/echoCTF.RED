<?php

namespace app\modules\activity\controllers;

use Yii;
use app\modules\activity\models\Notification;
use app\modules\activity\models\NotificationSearch;
use app\modules\frontend\models\Player;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/**
 * NotificationController implements the CRUD actions for Notification model.
 */
class NotificationController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return ArrayHelper::merge([
      'access' => [
        'class' => \yii\filters\AccessControl::class,
        'rules' => [
          '00filtered-actions' => [
            'actions' => ['create', 'delete', 'rotate'],
            'allow' => true,
            'roles' => ['@'],
          ]
        ],
      ],
      'verbs' => [
        'class' => VerbFilter::class,
        'actions' => [
          'delete-filtered' => ['POST'],
          'rotate' => ['POST'],
        ],
      ],
    ], parent::behaviors());
  }

  /**
   * Lists all Notification models.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new NotificationSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single Notification model.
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
   * Creates a new Notification model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return mixed
   */
  public function actionCreate()
  {

    $model = new Notification();
    if ($model->load(Yii::$app->request->post()) && $model->validate()) {
      if ($model->player_id == null) {
        $err = false;
        $connection = \Yii::$app->db;
        $transaction = $connection->beginTransaction();
        $query = Player::find()->withPresence()->where(['active' => 1, 'status' => 10]);
        if ($model->online) {
          $query->andHaving(['!=', 'online', 0]);
        }
        if ($model->ovpn) {
          $query->andHaving(['!=', 'ovpn', 0]);
        }
        // Send notification to all players
        try {
          $notif = new Notification;
          $notif->load(Yii::$app->request->post());
          foreach ($query->all() as $player) {

            if ($player->notify($notif->category, $notif->title, $notif->body, true, $notif->archived,true) !== true) {
              \Yii::$app->getSession()->addFlash('error', Html::errorSummary($notif));
              $err = true;
            }
          }
          $transaction->commit();
          if (!$err) {
            \Yii::$app->getSession()->addFlash('success', "Notifications send!");
            return $this->redirect(['index']);
          }
        } catch (\Throwable $e) {
          $transaction->rollBack();
          \Yii::$app->getSession()->addFlash('error', Html::encode($e->getMessage()));
        }
      } else if (($player = Player::findOne($model->player_id)) !== null && $player->notify($model->category, $model->title, $model->body, true, $model->archived,true)) {
        \Yii::$app->getSession()->addFlash('success', "Notification send!");
        return $this->redirect(['index']);
      } else {
        \Yii::$app->getSession()->addFlash('error', Html::errorSummary($model));
      }
    }
    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing Notification model.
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
   * Deletes an existing Notification model.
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
   * Deletes the Notification models matching the currently applied grid filters.
   * The filters are POSTed by the delete button on the index grid header.
   * @return mixed
   */
  public function actionDeleteFiltered()
  {
    $searchModel = new NotificationSearch();
    $dataProvider = $searchModel->search(['NotificationSearch' => Yii::$app->request->post()]);
    if ($searchModel->hasErrors()) {
      // an invalid filter makes search() return everything, never mass delete on that
      Yii::$app->session->setFlash('error', Yii::t('app', 'Invalid filters, nothing was deleted.'));
      return $this->redirect(['index']);
    }
    $query = clone $dataProvider->query;
    $ids = $query->select('notification.id')->orderBy([])->column();

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = empty($ids) ? 0 : Notification::deleteAll(['id' => $ids]);
      $trans->commit();
      if ($counter > 0)
        Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Notifications deleted', ['counter' => intval($counter)]));
      else
        Yii::$app->session->setFlash('info', Yii::t('app', 'No notifications matched the current filters.'));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete notifications: {error}', ['error' => Html::encode($e->getMessage())]));
    }
    return $this->redirect(['index']);
  }

  /**
   * Rotates notifications
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionRotate($archived_interval_minute = 180, $pending_interval_minute = 4320)
  {
    try {
      $affected = (int) Yii::$app->db->createCommand("CALL rotate_notifications(:archived_interval_minute,:pending_interval_minute)")
        ->bindValue(':archived_interval_minute', (int) $archived_interval_minute)
        ->bindValue(':pending_interval_minute', (int) $pending_interval_minute)
        ->execute();
      if ($affected > 0)
        Yii::$app->session->setFlash('success', Yii::t('app', 'Deleted {n,plural,=0{no notifications} =1{one notification} other{# notifications}}.', ['n' => $affected]));
      else
        Yii::$app->session->setFlash('info', Yii::t('app', "No notifications found to rotate."));
    } catch (\Throwable $e) {
      Yii::$app->session->setFlash('error', Html::encode($e->getMessage()));
    }
    return $this->redirect(['index']);
  }

  /**
   * Finds the Notification model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param integer $id
   * @return Notification the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = Notification::findOne($id)) !== null) {
      return $model;
    }

    throw new NotFoundHttpException('The requested page does not exist.');
  }
}
