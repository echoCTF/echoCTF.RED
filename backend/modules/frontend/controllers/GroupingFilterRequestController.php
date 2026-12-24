<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\GroupingFilterRequest;
use app\modules\frontend\models\GroupingFilterRequestSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * Filters that owners of a grouping asked for
 */
class GroupingFilterRequestController extends BaseController
{
  /**
   * @inheritDoc
   */
  public function behaviors()
  {
    return array_merge(
      parent::behaviors(),
      [
        'verbs' => [
          'class' => VerbFilter::class,
          'actions' => [
            'delete' => ['POST'],
            'delete-filtered' => ['POST'],
          ],
        ],
      ]
    );
  }

  /**
   * Lists the records.
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new GroupingFilterRequestSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new GroupingFilterRequest();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['index']);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * @param int $id ID
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);
    // an approved request already has its filter
    if ($model->status !== 'pending') {
      throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['index']);
    }

    return $this->render('update', ['model' => $model]);
  }

  /**
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {
    $this->findModel($id)->delete();

    return $this->redirect($this->request->referrer ?: ['index']);
  }

  /**
   * Deletes the currently filtered records.
   * @return \yii\web\Response
   */
  public function actionDeleteFiltered()
  {
    $query = (new GroupingFilterRequestSearch())->search($this->request->queryParams)->query;
    if ((int) $query->count() === (int) GroupingFilterRequest::find()->count()) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to delete all the records.'));
      return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = 0;
      foreach ($query->all() as $model) {
        $model->delete();
        $counter++;
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '{counter} filter requests deleted.', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete filter requests.'));
    }
    return $this->redirect(['index']);
  }

  /**
   * @param int $id ID
   * @return GroupingFilterRequest the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = GroupingFilterRequest::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
