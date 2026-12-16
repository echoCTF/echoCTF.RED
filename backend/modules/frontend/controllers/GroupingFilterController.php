<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\GroupingFilter;
use app\modules\frontend\models\GroupingFilterSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * GroupingFilterController implements the CRUD actions for GroupingFilter model.
 */
class GroupingFilterController extends BaseController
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
            'execute' => ['POST'],
          ],
        ],
      ]
    );
  }

  /**
   * Lists all GroupingFilter models.
   *
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new GroupingFilterSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single GroupingFilter model.
   * @param int $id ID
   * @return string
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    $model = $this->findModel($id);
    $dataProvider = new \yii\data\ActiveDataProvider([
      'query' => \app\modules\frontend\models\Player::find()->where(['player.id' => $model->matchingPlayerIds()])->with('profile'),
      'sort' => ['defaultOrder' => ['id' => SORT_ASC]],
    ]);
    return $this->render('view', [
      'model' => $model,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Moves the players that match the filter, and are not under the grouping already, to the grouping.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionExecute($id)
  {
    $model = $this->findModel($id);
    Yii::$app->session->setFlash('success', Yii::t('app', '{count,plural,=0{No players} =1{One player} other{# players}} moved to grouping {grouping}.', ['count' => $model->applyToPlayers(), 'grouping' => $model->grouping]));
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * Creates a new GroupingFilter model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new GroupingFilter();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing GroupingFilter model.
   * If update is successful, the browser will be redirected to the 'view' page.
   * @param int $id ID
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('update', [
      'model' => $model,
    ]);
  }

  /**
   * Deletes an existing GroupingFilter model.
   * If deletion is successful, the browser will be redirected to the 'index' page.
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
   * Finds the GroupingFilter model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param int $id ID
   * @return GroupingFilter the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = GroupingFilter::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
