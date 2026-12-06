<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use app\modules\moderation\models\AuditTargetIgnore;
use app\modules\moderation\models\AuditTargetIgnoreSearch;

/**
 * Management of the command lines the audit analysis leaves out for a target.
 * The list is used by `backend audit/import`, sessions already imported keep
 * their score until they are imported again with --force=1.
 */
class AuditIgnoreController extends \app\components\BaseController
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
        ],
      ],
    ]);
  }

  protected function findModel($id)
  {
    if (($model = AuditTargetIgnore::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested entry does not exist.');
    }
    return $model;
  }

  public function actionIndex()
  {
    $searchModel = new AuditTargetIgnoreSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  public function actionCreate()
  {
    $model = new AuditTargetIgnore();
    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      return $this->redirect(['index', 'AuditTargetIgnoreSearch' => ['target_id' => $model->target_id]]);
    }
    return $this->render('create', ['model' => $model]);
  }

  public function actionUpdate($id)
  {
    $model = $this->findModel($id);
    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      return $this->redirect(['index', 'AuditTargetIgnoreSearch' => ['target_id' => $model->target_id]]);
    }
    return $this->render('update', ['model' => $model]);
  }

  public function actionDelete($id)
  {
    $model = $this->findModel($id);
    $model->delete();
    return $this->redirect(['index', 'AuditTargetIgnoreSearch' => ['target_id' => $model->target_id]]);
  }
}
