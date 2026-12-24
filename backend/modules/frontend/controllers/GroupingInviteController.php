<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\GroupingInvite;
use app\modules\frontend\models\GroupingInviteSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * Invite links of the groupings
 */
class GroupingInviteController extends BaseController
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
            'generate' => ['POST'],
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
    $searchModel = new GroupingInviteSearch();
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
    $model = new GroupingInvite();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['index']);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * Generates an unlimited invite link from the groupings list.
   * @param int $grouping_id
   * @return \yii\web\Response
   */
  public function actionGenerate($grouping_id)
  {
    $model = new GroupingInvite(['grouping_id' => $grouping_id, 'single_use' => 0]);
    if ($model->save()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Invite link generated.'));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to generate the invite link.'));
    }
    return $this->redirect(['index', 'GroupingInviteSearch[grouping_id]' => $grouping_id]);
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
    $query = (new GroupingInviteSearch())->search($this->request->queryParams)->query;
    if ((int) $query->count() === (int) GroupingInvite::find()->count()) {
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
      Yii::$app->session->setFlash('success', Yii::t('app', '{counter} invites deleted.', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete invites.'));
    }
    return $this->redirect(['index']);
  }

  /**
   * @param int $id ID
   * @return GroupingInvite the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = GroupingInvite::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
