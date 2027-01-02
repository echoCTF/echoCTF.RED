<?php

namespace app\modules\llm\controllers;

use Yii;
use app\modules\llm\models\AuditSessionJudgement;
use app\modules\llm\models\AuditSessionJudgementSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;

/**
 * AuditSessionJudgementController implements the CRUD actions for AuditSessionJudgement model.
 */
class AuditSessionJudgementController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'class' => \yii\filters\AccessControl::class,
        'rules' => [
          'authActions' => [
            'allow' => true,
            'actions' => ['index', 'view'],
            'roles' => ['@'],
            'matchCallback' => function () {
              return \Yii::$app->user->identity->isAdmin;
            },
          ],
        ],
      ],
      'verbs' => [
        'actions' => [
          'delete-filtered' => ['POST'],
        ],
      ],
    ]);
  }

  /**
   * Lists all AuditSessionJudgement models.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new AuditSessionJudgementSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single AuditSessionJudgement model.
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
   * Creates a new AuditSessionJudgement model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return mixed
   */
  public function actionCreate()
  {
    $model = new AuditSessionJudgement();

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing AuditSessionJudgement model.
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
   * Deletes an existing AuditSessionJudgement model.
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
   * Deletes the records matching the filters of the grid.
   * @return \yii\web\Response
   */
  public function actionDeleteFiltered()
  {
    $query = (new AuditSessionJudgementSearch())->search($this->request->queryParams)->query;
    if ((int) $query->count() === (int) AuditSessionJudgement::find()->count()) {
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
      Yii::$app->session->setFlash('success', Yii::t('app', '{counter} judgements deleted.', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete judgements.'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Finds the AuditSessionJudgement model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param integer $id
   * @return AuditSessionJudgement the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = AuditSessionJudgement::findOne($id)) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
