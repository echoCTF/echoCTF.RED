<?php

namespace app\modules\content\controllers;

use Yii;
use app\modules\content\models\Pages;
use app\modules\content\models\PagesSearch;
use app\modules\settings\models\UrlRoute;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;

/**
 * PagesController implements the CRUD actions for Pages model.
 */
class PagesController extends \app\components\BaseController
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
    ], parent::behaviors());
  }

  /**
   * Lists all Pages models.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new PagesSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single Pages model.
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
   * Creates a new Pages model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return mixed
   */
  public function actionCreate()
  {
    $model = new Pages();

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      if ($model->createRoute) {
        $route = new UrlRoute(['source' => '<slug:' . $model->slug . '>', 'destination' => 'static-page/view']);
        if ($route->save()) {
          Yii::$app->session->addFlash('success', Yii::t('app', 'URL route created for the slug.'));
        } else {
          Yii::$app->session->addFlash('warning', Yii::t('app', 'The page was created but the URL route was not: {errors}', ['errors' => implode(' ', $route->getErrorSummary(true))]));
        }
      }
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing Pages model.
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
   * Deletes an existing Pages model.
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
   * Finds the Pages model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param integer $id
   * @return Pages the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = Pages::findOne($id)) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
