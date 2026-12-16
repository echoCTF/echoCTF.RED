<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\PlayerSuspend;
use app\modules\frontend\models\PlayerSuspendSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * PlayerSuspendController implements the CRUD actions for PlayerSuspend model.
 */
class PlayerSuspendController extends BaseController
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
   * Lists all PlayerSuspend models.
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new PlayerSuspendSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single PlayerSuspend model.
   * @param int $id Player ID
   * @return string
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    return $this->render('view', ['model' => $this->findModel($id)]);
  }

  /**
   * Creates a new PlayerSuspend model and sets the status of the player to suspended.
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new PlayerSuspend();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->suspend()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Player [{id}] status set to suspended.', ['id' => $model->player_id]));
      return $this->redirect(['index']);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * Updates an existing PlayerSuspend model.
   * @param int $id Player ID
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['index']);
    }

    return $this->render('update', ['model' => $model]);
  }

  /**
   * Deletes an existing PlayerSuspend model.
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
   * @param int $id Player ID
   * @return PlayerSuspend the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = PlayerSuspend::findOne(['player_id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
