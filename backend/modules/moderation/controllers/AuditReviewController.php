<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use app\modules\activity\models\Headshot;
use app\modules\activity\models\PlayerTargetHelp;
use app\modules\activity\models\Writeup;
use app\modules\frontend\models\Player;
use app\modules\moderation\models\Abuser;
use app\modules\moderation\models\AuditPair;
use app\modules\moderation\models\AuditReviewSearch;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditSessionSearch;

/**
 * The review queue of the audit: one merged session (AuditPair) after the other, decided with one click.
 */
class AuditReviewController extends \app\components\BaseController
{
  /** the decisions of the entry page, with their keys */
  const DECISIONS = ['human' => ['Human', 'h', 'success'], 'agent' => ['Agent', 'a', 'danger'], 'inconclusive' => ['Inconclusive', 'i', 'secondary']];

  /** seconds an open entry is not offered as the next one to another moderator */
  const CLAIM = 600;

  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'rules' => [
          // BaseController lets any logged in user reach index and view, the audit data is admin only
          'authActions' => ['allow' => false],
        ],
      ],
      'verbs' => [
        'actions' => [
          'decide' => ['POST'],
          'attach-pair' => ['POST'],
          'delete-filtered' => ['POST'],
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

  public function actionIndex()
  {
    // the list starts the queue again, the skipped entries come back
    Yii::$app->session->remove('audit-review-skipped');
    $searchModel = new AuditReviewSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  /**
   * One entry. With abuser=1, after the Agent decision, the filled in abuser entry is on top.
   */
  public function actionView($id, $abuser = 0)
  {
    if (($model = AuditPair::findOne((int)$id)) === null) {
      // the last session of the entry was deleted from its grid
      return $this->redirect(['next']);
    }
    $this->claim($model->id);
    $key = ['player_id' => $model->player_id, 'target_id' => $model->target_id];
    // the bundles of the pair in the grid of the merged page, oldest first
    $provider = (new AuditSessionSearch(['with_deleted' => true, 'with_suspended' => true]))->search(['AuditSessionSearch' => $key + ['review_status' => '']]);
    $provider->sort->defaultOrder = ['started_at' => SORT_ASC];
    return $this->render('view', [
      'model' => $model,
      'sessionProvider' => $provider,
      'abuser' => (bool)$abuser,
      'waiting' => AuditReviewSearch::waiting(),
      'headshot' => Headshot::findOne($key),
      'writeups' => (int)Writeup::find()->where(['target_id' => $model->target_id])->count(),
      'activated' => PlayerTargetHelp::findOne($key),
    ]);
  }

  /**
   * Open the first entry of the queue that is not skipped and not open by another moderator.
   */
  public function actionNext()
  {
    $skip = (array)Yii::$app->session->get('audit-review-skipped', []);
    while (($pair = AuditReviewSearch::nextInQueue($skip)) !== null) {
      if ($this->claim($pair->id)) {
        return $this->redirect(['view', 'id' => $pair->id]);
      }
      $skip[] = $pair->id;
    }
    Yii::$app->session->setFlash('info', 'The queue has no more entries for you.');
    return $this->redirect(['index']);
  }

  /**
   * @return bool false when another moderator has the entry open
   */
  private function claim($id)
  {
    $key = ['audit-review', (int)$id];
    $me = (int)Yii::$app->user->id;
    $owner = Yii::$app->cache->get($key);
    if ($owner !== false && (int)$owner !== $me) {
      return false;
    }
    Yii::$app->cache->set($key, $me, self::CLAIM);
    return true;
  }

  public function actionSkip($id)
  {
    $skip = (array)Yii::$app->session->get('audit-review-skipped', []);
    $skip[] = (int)$id;
    Yii::$app->session->set('audit-review-skipped', $skip);
    Yii::$app->cache->delete(['audit-review', (int)$id]);
    return $this->redirect(['next']);
  }

  /**
   * Save the decision posted as status. Nothing is saved when the sessions of the entry changed
   * since the page was shown (merged posted back), so a session nobody saw is not marked reviewed.
   */
  public function actionDecide($id)
  {
    $model = $this->findPair($id);
    $status = (string)Yii::$app->request->post('status');
    if (!isset(self::DECISIONS[$status])) {
      throw new BadRequestHttpException('Invalid decision.');
    }
    if ((string)Yii::$app->request->post('merged') !== (string)$model->merged_session_id) {
      Yii::$app->session->setFlash('error', 'The sessions of this entry changed, nothing was saved. Look at it again.');
      return $this->redirect(['view', 'id' => $model->id]);
    }
    $trans = AuditPair::getDb()->beginTransaction();
    try {
      $model->review($status);
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', 'The decision was not saved.');
      return $this->redirect(['view', 'id' => $model->id]);
    }
    if ($status === 'agent') {
      return $this->redirect(['view', 'id' => $model->id, 'abuser' => 1]);
    }
    Yii::$app->session->setFlash('success', 'Merged session ' . $model->id . ': ' . self::DECISIONS[$status][0] . '.');
    return $this->redirect(['next']);
  }

  /**
   * Save the abuser entry of the entry page, then open the next one.
   */
  public function actionAttachPair($id)
  {
    $model = $this->findPair($id);
    $req = Yii::$app->request;
    $who = trim((string)$req->post('player'));
    $player = $who === '' ? null : (ctype_digit($who) ? Player::findOne((int)$who) : Player::findOne(['username' => $who]));
    if ($player === null) {
      Yii::$app->session->setFlash('error', 'Player not found.');
      return $this->redirect(['view', 'id' => $model->id, 'abuser' => 1]);
    }
    $abuser = Abuser::fromAudit($model, 'audit_pair', $player->id, (string)$req->post('title'), (string)$req->post('body'));
    if (!$abuser->save()) {
      Yii::$app->session->setFlash('error', implode(' ', $abuser->getErrorSummary(true)));
      return $this->redirect(['view', 'id' => $model->id, 'abuser' => 1]);
    }
    Yii::$app->session->setFlash('success', 'Added abuser entry #' . $abuser->id . ' for ' . $player->username . '.');
    return $this->redirect(['next']);
  }

  /**
   * Delete from the database the merged sessions that match the filters of the list, on all its pages.
   * Their sessions are kept. Refused when the filters match all the merged sessions.
   */
  public function actionDeleteFiltered()
  {
    $filters = Yii::$app->request->post('AuditReviewSearch', []);
    $filters = is_array($filters) ? $filters : [];
    $back = ['index', 'AuditReviewSearch' => $filters];
    $pairs = (new AuditReviewSearch())->matching(['AuditReviewSearch' => $filters])->all();
    if (count($pairs) === (int)AuditSession::leaveOutSuspended(AuditPair::find())->count()) {
      Yii::$app->session->setFlash('error', 'The filters match all the merged sessions, they cannot all be deleted.');
      return $this->redirect($back);
    }
    $trans = AuditPair::getDb()->beginTransaction();
    try {
      foreach ($pairs as $pair) {
        $pair->delete();
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', count($pairs) . ' merged session(s) deleted.');
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', 'The operation failed, nothing was changed.');
    }
    return $this->redirect($back);
  }
}
