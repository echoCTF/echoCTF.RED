<?php

namespace app\modules\llm\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\web\NotFoundHttpException;
use app\modules\llm\models\AuditSessionJudgement;
use app\modules\llm\models\LlmProvider;
use app\modules\moderation\models\AuditSession;

/**
 * The LLM judgement tab of an audit session.
 */
class AuditJudgementController extends \app\components\BaseController
{
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'rules' => [
          // any logged in user can judge, added to index and view of BaseController
          'authActions' => ['actions' => ['judge']],
        ],
      ],
      'verbs' => [
        'actions' => [
          'judge' => ['POST'],
        ],
      ],
    ]);
  }

  protected function findSession($id)
  {
    if (($model = AuditSession::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested session does not exist.');
    }
    return $model;
  }

  /**
   * The LLM judgement tab of the view of a session: the providers to ask and the earlier judgements.
   */
  public function actionIndex($id)
  {
    $model = $this->findSession($id);
    return Json::encode(trim($this->renderAjax('index', [
      'model' => $model,
      'providers' => LlmProvider::options(),
      'judgements' => AuditSessionJudgement::find()->where(['audit_session_id' => $model->id])->orderBy(['id' => SORT_DESC])->all(),
    ])));
  }

  /**
   * Ask the posted provider to judge the session and save its answer.
   */
  public function actionJudge($id)
  {
    $model = $this->findSession($id);
    $provider = LlmProvider::find()->enabled()->andWhere(['id' => (int)Yii::$app->request->post('provider_id')])->one();
    if ($provider === null) {
      Yii::$app->session->setFlash('error', 'Choose a provider.');
    } elseif ($model->analyzed_at === null) {
      Yii::$app->session->setFlash('error', 'The session is not analyzed yet.');
    } elseif (($judgement = AuditSessionJudgement::judge($model, $provider, $error)) === null) {
      Yii::$app->session->setFlash('error', \yii\helpers\Html::encode($error));
    } else {
      Yii::$app->session->setFlash('success', 'Judgement saved: ' . $judgement->verdict . '.');
    }
    return $this->redirect(['/moderation/audit/view', 'id' => $model->id]);
  }
}
