<?php

namespace app\modules\content\controllers;

use Yii;
use app\modules\content\models\News;
use app\modules\content\models\NewsSearch;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;

/**
 * NewsController implements the CRUD actions for News model.
 */
class NewsController extends \app\components\BaseController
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
            'actions' => ['update', 'delete'],
            'allow' => true,
            'roles' => ['@'],
          ]
        ],
      ],
      'verbs' => [
        'class' => VerbFilter::class,
        'actions' => [
          'discord' => ['POST'],
        ],
      ],
    ], parent::behaviors());
  }

  /**
   * Lists all News models.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new NewsSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single News model.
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
   * Creates a new News model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return mixed
   */
  public function actionCreate()
  {
    $model = new News();

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      if ($model->post_to_discord) {
        $this->sendToDiscord($model);
      }
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing News model.
   * If update is successful, the browser will be redirected to the 'view' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      if ($model->post_to_discord) {
        $this->sendToDiscord($model);
      }
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('update', [
      'model' => $model,
    ]);
  }

  /**
   * Deletes an existing News model.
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
   * Posts an existing News model to discord webhook
   * Upon submission (successful or not), the browser will be redirected to the 'index' page and display an appropriate messages.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDiscord($id)
  {
    $this->sendToDiscord($this->findModel($id));
    return $this->redirect(['index']);
  }

  /**
   * Posts a News model to the discord webhook and sets the result flash message
   * @param News $model
   */
  protected function sendToDiscord(News $model)
  {
    try {
      $model->toDiscord();
      Yii::$app->session->setFlash('success', Yii::t('app', 'News item got send to the discord news webhook'));
    } catch (\Throwable $e) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to send news item to discord webhook'));
    }
  }

  /**
   * Finds the News model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param integer $id
   * @return News the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = News::findOne($id)) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
