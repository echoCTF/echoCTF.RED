<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\Grouping;
use app\modules\frontend\models\GroupingSearch;
use app\components\BaseController;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * GroupingController implements the CRUD actions for Grouping model.
 */
class GroupingController extends BaseController
{
  /**
   * @inheritDoc
   */
  public function behaviors()
  {
    return ArrayHelper::merge(
      parent::behaviors(),
      [
        'verbs' => [
          'class' => VerbFilter::class,
          'actions' => [
            'delete' => ['POST'],
            'import' => ['POST'],
          ],
        ],
      ]
    );
  }

  /**
   * Lists all Grouping models.
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new GroupingSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Imports the groupings of the `academic_N` sysconfig keys that are not in
   * the table.
   * @return \yii\web\Response
   */
  public function actionImport()
  {
    $count = Grouping::importFromSysconfig();
    Yii::$app->session->setFlash('success', Yii::t('app', 'Imported {n} groupings.', ['n' => $count]));

    return $this->redirect(['index']);
  }

  /**
   * Creates a new Grouping model.
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new Grouping();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['index']);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * Updates an existing Grouping model.
   * @param int $id ID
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
   * Deletes an existing Grouping model, group 0 cannot be deleted.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {
    if ($this->findModel($id)->delete() === false) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'This grouping cannot be deleted.'));
    } else {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Grouping deleted.'));
    }

    return $this->redirect(['index']);
  }

  /**
   * @param int $id ID
   * @return Grouping the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = Grouping::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
