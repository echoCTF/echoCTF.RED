<?php

namespace app\modules\sales\controllers;

use Yii;
use app\modules\sales\models\SubscriptionCancellation;
use app\modules\sales\models\SubscriptionCancellationSearch;
use yii\web\NotFoundHttpException;

/**
 * SubscriptionCancellationController implements the list, view, delete and truncate actions for SubscriptionCancellation models.
 */
class SubscriptionCancellationController extends \app\components\BaseController
{
  /**
   * Lists all SubscriptionCancellation models.
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new SubscriptionCancellationSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single SubscriptionCancellation model.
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
   * Deletes an existing SubscriptionCancellation model.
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
   * Empties the subscription_cancellation table
   * @return \yii\web\Response
   */
  public function actionTruncate()
  {
    Yii::$app->db->createCommand()->truncateTable('subscription_cancellation')->execute();
    return $this->redirect(['index']);
  }

  /**
   * Finds the SubscriptionCancellation model based on its primary key value.
   * @param int $id ID
   * @return SubscriptionCancellation the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = SubscriptionCancellation::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
