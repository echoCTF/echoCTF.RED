<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use app\modules\moderation\models\AuditPair;
use app\modules\moderation\models\AuditPairSearch;

/**
 * The review queue of the audit: one merged session (AuditPair) after the other, decided with one click.
 */
class AuditReviewController extends \app\components\BaseController
{
  /** the decisions of the entry page, with their keys */
  const DECISIONS = ['human' => ['Human', 'h', 'success'], 'agent' => ['Agent', 'a', 'orange'], 'inconclusive' => ['Inconclusive', 'i', 'secondary']];

  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'verbs' => [
        'actions' => [
          'decide' => ['POST'],
        ],
      ],
    ]);
  }

  protected function findPair($id)
  {
    if (($model = AuditPair::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested pair does not exist.');
    }
    return $model;
  }

  /**
   * Open the first entry of the queue that is not skipped.
   */
  public function actionNext()
  {
    $skip = (array)Yii::$app->session->get('audit-review-skipped', []);
    if (($pair = AuditPairSearch::nextInQueue($skip)) !== null) {
      return $this->redirect(['audit/pair', 'id' => $pair->id, 'review' => 1]);
    }
    Yii::$app->session->setFlash('info', 'The queue has no more entries for you.');
    return $this->redirect(['audit/pairs']);
  }

  public function actionSkip($id)
  {
    $skip = (array)Yii::$app->session->get('audit-review-skipped', []);
    $skip[] = (int)$id;
    Yii::$app->session->set('audit-review-skipped', $skip);
    return $this->redirect(['next']);
  }

  /**
   * Save the decision posted as status. Nothing is saved when the sessions of the entry changed
   * since the page was shown (merged posted back), so a session nobody saw is not marked reviewed.
   * With review=1 the next entry opens, else the page of the entry comes back.
   */
  public function actionDecide($id, $review = 0)
  {
    $model = $this->findPair($id);
    $back = ['audit/pair', 'id' => $model->id, 'review' => $review ? 1 : null];
    $status = (string)Yii::$app->request->post('status');
    if (!isset(self::DECISIONS[$status])) {
      throw new BadRequestHttpException('Invalid decision.');
    }
    if ((string)Yii::$app->request->post('merged') !== (string)$model->merged_session_id) {
      Yii::$app->session->setFlash('error', 'The sessions of this entry changed, nothing was saved. Look at it again.');
      return $this->redirect($back);
    }
    $trans = AuditPair::getDb()->beginTransaction();
    try {
      $model->review($status);
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', 'The decision was not saved.');
      return $this->redirect($back);
    }
    if ($status === 'agent') {
      return $this->redirect($back + ['abuser' => 1]);
    }
    Yii::$app->session->setFlash('success', 'Merged session ' . $model->id . ': ' . self::DECISIONS[$status][0] . '.');
    return $this->redirect($review ? ['next'] : $back);
  }
}
