<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\Grouping;
use app\modules\frontend\models\GroupingSearch;
use app\modules\frontend\models\GroupingFilterRequest;
use yii\data\ActiveDataProvider;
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
            'delete-filtered' => ['POST'],
            'import' => ['POST'],
            'approve-name' => ['POST'],
            'reject-name' => ['POST'],
            'approve-filter' => ['POST'],
            'reject-filter' => ['POST'],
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
      'requestProvider' => new ActiveDataProvider([
        'query' => GroupingFilterRequest::find()->where(['status' => 'pending'])->orderBy(['created_at' => SORT_ASC]),
        'sort' => false,
      ]),
    ]);
  }

  /**
   * Publishes the names that the owner of a grouping asked for. The names shown
   * to the admin are posted, when the owner changed them since nothing is approved.
   * @param int $id ID
   * @return \yii\web\Response
   */
  public function actionApproveName($id)
  {
    $model = $this->findModel($id);
    if ((string) $model->pending_name !== $this->request->post('name') || (string) $model->pending_short !== $this->request->post('short')) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Not approved, the pending name changed since you opened the page.'));
      return $this->redirect(['index']);
    }
    $names = trim($model->pending_name . ' / ' . $model->pending_short, ' /');
    if ($model->approveNames()) {
      if ($names !== '' && $model->owner !== null) {
        $model->owner->notify('success', Yii::t('app', 'Group name approved: {names}', ['names' => $names]), Yii::t('app', 'The name you submitted ({names}) was approved.', ['names' => $names]));
      }
      Yii::$app->session->setFlash('success', Yii::t('app', 'Name approved.'));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to approve the name.'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Discards the names that the owner of a grouping asked for.
   * @param int $id ID
   * @return \yii\web\Response
   */
  public function actionRejectName($id)
  {
    $model = $this->findModel($id);
    $names = trim($model->pending_name . ' / ' . $model->pending_short, ' /');
    $model->updateAttributes(['pending_name' => null, 'pending_short' => null]);
    if ($names !== '' && $model->owner !== null) {
      $model->owner->notify('info', Yii::t('app', 'Group name rejected: {names}', ['names' => $names]), Yii::t('app', 'The name you submitted ({names}) was rejected. You can submit another one.', ['names' => $names]));
    }
    Yii::$app->session->setFlash('success', Yii::t('app', 'Name rejected.'));
    return $this->redirect(['index']);
  }

  /**
   * Creates the grouping filter of a pending request.
   * @param int $id request ID
   * @return \yii\web\Response
   */
  public function actionApproveFilter($id)
  {
    $request = $this->findRequest($id);
    if ($request->approve()) {
      if ($request->grouping->owner !== null) {
        $request->grouping->owner->notify('success', Yii::t('app', 'Group {filter} filter approved: {value}', ['filter' => $request->filter, 'value' => $request->value]), Yii::t('app', 'The {filter} filter you submitted ({value}) was approved.', ['filter' => $request->filter, 'value' => $request->value]));
      }
      Yii::$app->session->setFlash('success', Yii::t('app', 'Filter approved.'));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to create the filter.'));
    }
    return $this->redirect($this->request->referrer ?: ['index']);
  }

  /**
   * Deletes a pending filter request and notifies the owner.
   * @param int $id request ID
   * @return \yii\web\Response
   */
  public function actionRejectFilter($id)
  {
    $request = $this->findRequest($id);
    $request->delete();
    if ($request->grouping->owner !== null) {
      $request->grouping->owner->notify('info', Yii::t('app', 'Group {filter} filter rejected: {value}', ['filter' => $request->filter, 'value' => $request->value]), Yii::t('app', 'The {filter} filter you submitted ({value}) was rejected. You can submit another one.', ['filter' => $request->filter, 'value' => $request->value]));
    }
    Yii::$app->session->setFlash('success', Yii::t('app', 'Filter rejected.'));
    return $this->redirect($this->request->referrer ?: ['index']);
  }

  /**
   * @param int $id ID
   * @return GroupingFilterRequest the pending request
   * @throws NotFoundHttpException if there is none
   */
  protected function findRequest($id)
  {
    if (($model = GroupingFilterRequest::findOne(['id' => $id, 'status' => 'pending'])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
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
   * Deletes the currently filtered groupings, except group 0.
   * @return \yii\web\Response
   */
  public function actionDeleteFiltered()
  {
    $query = (new GroupingSearch())->search($this->request->queryParams)->query;
    if ((int) $query->count() === (int) Grouping::find()->count()) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to delete all the records.'));
      return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = 0;
      foreach ($query->all() as $model) {
        if ($model->delete() !== false) {
          $counter++;
        }
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '{counter} groupings deleted.', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete groupings.'));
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
