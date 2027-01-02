<?php

namespace app\modules\llm\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\web\NotFoundHttpException;
use app\modules\llm\models\AuditSessionJudgement;
use app\modules\llm\models\LlmProvider;
use app\modules\moderation\models\AuditPair;
use app\modules\moderation\models\AuditSession;

/**
 * The LLM judgement tab of an audit session and of a merged session.
 */
class AuditJudgementController extends \app\components\BaseController
{
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'rules' => [
          // any logged in user can judge a session, added to index and view of BaseController, the merged ones are admin only
          'authActions' => ['actions' => ['judge']],
        ],
      ],
      'verbs' => [
        'actions' => [
          'judge' => ['POST'],
          'judge-pair' => ['POST'],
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

  protected function findPair($id)
  {
    if (($model = AuditPair::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested pair does not exist.');
    }
    return $model;
  }

  /**
   * The LLM judgement tab of the view of a session.
   */
  public function actionIndex($id)
  {
    $model = $this->findSession($id);
    return $this->tab($model, 'judge', ['audit_session_id' => $model->id]);
  }

  /**
   * The LLM judgement tab of the merged session page and of the review entry page.
   */
  public function actionPair($id)
  {
    $model = $this->findPair($id);
    return $this->tab($model, 'judge-pair', ['audit_pair_id' => $model->id]);
  }

  /**
   * The providers to ask, the queued one and the earlier judgements.
   * @param AuditSession|AuditPair $model
   * @param string $action the action of the Judge button
   * @param array $condition the judgements of the model
   */
  private function tab($model, $action, array $condition)
  {
    return Json::encode(trim($this->renderAjax('index', [
      'model' => $model,
      'action' => $action,
      'providers' => LlmProvider::options(),
      'queued' => LlmProvider::findOne($model->llm_provider_id),
      'judgements' => AuditSessionJudgement::find()->where($condition)->orderBy(['id' => SORT_DESC])->all(),
    ])));
  }

  /**
   * Queue the session for `backend audit/judge`, with the posted provider.
   */
  public function actionJudge($id)
  {
    $model = $this->findSession($id);
    $this->queue($model);
    return $this->redirect(['/moderation/audit/view', 'id' => $model->id]);
  }

  /**
   * Queue the merged session for `backend audit/judge`, with the posted provider.
   */
  public function actionJudgePair($id)
  {
    $model = $this->findPair($id);
    $this->queue($model);
    // the button is on the merged session page and on the review entry page
    return $this->redirect(Yii::$app->request->referrer ?: ['/moderation/audit/pair', 'id' => $model->id]);
  }

  /**
   * @param AuditSession|AuditPair $model
   */
  private function queue($model)
  {
    $provider = LlmProvider::find()->enabled()->andWhere(['id' => (int)Yii::$app->request->post('provider_id')])->one();
    if ($provider === null) {
      Yii::$app->session->setFlash('error', 'Choose a provider.');
    } elseif ($model->analyzed_at === null) {
      Yii::$app->session->setFlash('error', 'The session is not analyzed yet.');
    } else {
      $model->updateAttributes(['llm_provider_id' => $provider->id]);
      Yii::$app->session->setFlash('success', 'Queued, the answer is added to the LLM judgement tab when it is ready.');
    }
  }
}
