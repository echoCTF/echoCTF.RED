<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use app\modules\moderation\models\AuditSessionDeleted;
use app\modules\moderation\models\AuditSessionDeletedSearch;

/**
 * Management of the bundles that `backend audit/import` does not import,
 * because their session was deleted from the database.
 */
class AuditDeletedController extends \app\components\BaseController
{
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'rules' => [
          // BaseController lets any logged in user reach index and view, this data is admin only
          'authActions' => ['allow' => false],
        ],
      ],
      'verbs' => [
        'actions' => [
          'delete' => ['POST'],
          'delete-matching' => ['POST'],
        ],
      ],
    ]);
  }

  protected function findModel($bundle)
  {
    if (($model = AuditSessionDeleted::findOne(['bundle' => (string)$bundle])) === null) {
      throw new NotFoundHttpException('The requested entry does not exist.');
    }
    return $model;
  }

  public function actionIndex()
  {
    $searchModel = new AuditSessionDeletedSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  public function actionView($bundle)
  {
    return $this->render('view', ['model' => $this->findModel($bundle)]);
  }

  public function actionCreate()
  {
    $model = new AuditSessionDeleted(['scenario' => 'create']);
    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      Yii::$app->session->setFlash('success', 'The bundle will not be imported.');
      return $this->redirect(['view', 'bundle' => $model->bundle]);
    }
    return $this->render('create', ['model' => $model]);
  }

  public function actionUpdate($bundle)
  {
    $model = $this->findModel($bundle);
    $model->scenario = 'update';
    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      return $this->redirect(['view', 'bundle' => $model->bundle]);
    }
    return $this->render('update', ['model' => $model]);
  }

  /**
   * Remove every entry matching the filters of the index, all of them when no filter is set.
   */
  public function actionDeleteMatching()
  {
    $searchModel = new AuditSessionDeletedSearch();
    $n = 0;
    foreach ($searchModel->matching(Yii::$app->request->post())->each() as $model) {
      $n += (int)$model->delete();
    }
    Yii::$app->session->setFlash('success', "$n entries removed, `audit/import` imports their bundles again.");
    return $this->redirect(['index']);
  }

  public function actionDelete($bundle)
  {
    $this->findModel($bundle)->delete();
    Yii::$app->session->setFlash('success', 'Entry removed, `audit/import` imports the bundle again.');
    return $this->redirect(['index']);
  }
}
