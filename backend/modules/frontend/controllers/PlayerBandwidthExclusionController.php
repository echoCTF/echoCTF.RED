<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\PlayerBandwidthExclusion;
use app\modules\frontend\models\PlayerBandwidthExclusionSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * PlayerBandwidthExclusionController implements the CRUD actions for PlayerBandwidthExclusion model.
 */
class PlayerBandwidthExclusionController extends BaseController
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
          ],
        ],
      ]
    );
  }

  /**
   * Lists all PlayerBandwidthExclusion models.
   *
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new PlayerBandwidthExclusionSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single PlayerBandwidthExclusion model.
   * @param int $id Player ID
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
   * Creates a new PlayerBandwidthExclusion model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new PlayerBandwidthExclusion();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->player_id]);
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing PlayerBandwidthExclusion model.
   * If update is successful, the browser will be redirected to the 'view' page.
   * @param int $id Player ID
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->player_id]);
    }

    return $this->render('update', [
      'model' => $model,
    ]);
  }

  /**
   * Deletes an existing PlayerBandwidthExclusion model.
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @param int $id Player ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {
    $this->findModel($id)->delete();

    return $this->redirect(['index']);
  }

  /**
   * Finds the PlayerBandwidthExclusion model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param int $id Player ID
   * @return PlayerBandwidthExclusion the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = PlayerBandwidthExclusion::findOne(['player_id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
