<?php

namespace app\modules\sales\controllers;

use Yii;
use app\modules\sales\models\SubscriptionEvent;
use app\modules\sales\models\SubscriptionEventSearch;
use yii\web\NotFoundHttpException;
use yii\helpers\ArrayHelper;

/**
 * SubscriptionEventController implements the list, view, delete, delete filtered and truncate actions for SubscriptionEvent models.
 */
class SubscriptionEventController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'verbs' => [
        'actions' => [
          'delete-filtered' => ['POST'],
        ],
      ],
    ]);
  }

  /**
   * Lists all SubscriptionEvent models.
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new SubscriptionEventSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single SubscriptionEvent model.
   * @param int $id ID
   * @return string
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    return $this->render('view', [
      'model' => $this->findModel($id),
    ]);
  }

  /**
   * Deletes an existing SubscriptionEvent model.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {
    $this->findModel($id)->delete();

    return $this->redirect(['index']);
  }

  /**
   * Deletes the SubscriptionEvent models matching the grid filters
   * @return \yii\web\Response
   */
  public function actionDeleteFiltered()
  {
    $searchModel = new SubscriptionEventSearch();
    $query = $searchModel->search(['SubscriptionEventSearch' => Yii::$app->request->post()])->query;
    if (intval($query->count()) === intval(SubscriptionEvent::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to delete all the records. Use the <b>Truncate</b> operation instead.'));
      return $this->redirect(['index']);
    }

    $counter = SubscriptionEvent::deleteAll(['id' => $query->select('subscription_event.id')->column()]);
    Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Subscription events deleted', ['counter' => $counter]));
    return $this->redirect(['index']);
  }

  /**
   * Empties the subscription_event table
   * @return \yii\web\Response
   */
  public function actionTruncate()
  {
    Yii::$app->db->createCommand()->truncateTable('subscription_event')->execute();
    return $this->redirect(['index']);
  }

  /**
   * Finds the SubscriptionEvent model based on its primary key value.
   * @param int $id ID
   * @return SubscriptionEvent the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = SubscriptionEvent::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
