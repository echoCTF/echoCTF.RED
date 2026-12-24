<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\GroupingInviteUse;
use app\modules\frontend\models\GroupingInviteUseSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * Players who joined through an invite link
 */
class GroupingInviteUseController extends BaseController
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
    $searchModel = new GroupingInviteUseSearch();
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
    $model = new GroupingInviteUse();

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
    $query = (new GroupingInviteUseSearch())->search($this->request->queryParams)->query;
    if ((int) $query->count() === (int) GroupingInviteUse::find()->count()) {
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
      Yii::$app->session->setFlash('success', Yii::t('app', '{counter} invite uses deleted.', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete invite uses.'));
    }
    return $this->redirect(['index']);
  }

  /**
   * @param int $id ID
   * @return GroupingInviteUse the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = GroupingInviteUse::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
