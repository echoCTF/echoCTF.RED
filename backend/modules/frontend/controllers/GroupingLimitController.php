<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\GroupingLimit;
use app\modules\frontend\models\GroupingLimitSearch;
use app\components\BaseController;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * GroupingLimitController implements the CRUD actions for GroupingLimit model.
 */
class GroupingLimitController extends BaseController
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
            'reset-notices' => ['POST'],
            'validate' => ['POST'],
          ],
        ],
      ]
    );
  }

  /**
   * Lists all GroupingLimit models.
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new GroupingLimitSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single GroupingLimit model.
   * @param int $id ID
   * @return string
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    return $this->render('view', ['model' => $this->findModel($id)]);
  }

  /**
   * Clears the 90% and the full notice sent, so the notices are sent again
   * when the grouping is at 90% or full.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionResetNotices($id)
  {
    $model = $this->findModel($id);
    $model->updateAttributes(['notified_warning_at' => null, 'notified_full_at' => null]);
    Yii::$app->session->setFlash('success', Yii::t('app', 'The notices of grouping {g} were reset, they are sent again when the group is at 90% or full.', ['g' => $model->grouping]));

    return $this->redirect($this->request->referrer ?: ['view', 'id' => $model->id]);
  }

  /**
   * Checks every limit and sends the notice that is due: the 90% notice when the
   * group is at 90% or more of its limit and below 100%, the full notice when it
   * is at the limit or above. A notice that was already sent is not sent again,
   * use the reset of the notices for that.
   * @return \yii\web\Response
   */
  public function actionValidate()
  {
    $checked = 0;
    $warning = 0;
    $full = 0;
    foreach (GroupingLimit::find()->orderBy(['grouping' => SORT_ASC])->all() as $limit) {
      $checked++;
      $sent = \app\components\GroupingLimitNotifier::check($limit->grouping);
      if ($sent === 'warning') {
        $warning++;
      } elseif ($sent === 'full') {
        $full++;
      }
    }
    Yii::$app->session->setFlash('success', Yii::t('app', 'Checked {n} limits, sent {w} 90% notices and {f} full notices.', ['n' => $checked, 'w' => $warning, 'f' => $full]));

    return $this->redirect(['index']);
  }

  /**
   * Creates a new GroupingLimit model.
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new GroupingLimit();

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['index']);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * Updates an existing GroupingLimit model.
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
   * Deletes an existing GroupingLimit model.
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
   * @param int $id ID
   * @return GroupingLimit the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = GroupingLimit::findOne(['id' => $id])) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
