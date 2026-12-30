<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\helpers\ArrayHelper;
use app\modules\frontend\models\Player;
use app\modules\moderation\models\Abuser;
use app\modules\moderation\models\AuditMatch;
use app\modules\moderation\models\AuditMatchSearch;
use app\modules\moderation\models\AuditSession;

/**
 * The matches of `backend audit/compare` that a moderator decides on.
 */
class AuditMatchController extends \app\components\BaseController
{
  /** the decisions of the entry page, with their keys */
  const DECISIONS = ['confirmed' => ['Confirm', 'c', 'danger'], 'dismissed' => ['Dismiss', 'd', 'success']];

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
          'attach' => ['POST'],
          'delete-filtered' => ['POST'],
        ],
      ],
    ]);
  }

  protected function findMatch($id)
  {
    if (($model = AuditMatch::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested match does not exist.');
    }
    return $model;
  }

  public function actionIndex()
  {
    // the list starts the queue again, the skipped matches come back
    Yii::$app->session->remove('audit-match-skipped');
    $searchModel = new AuditMatchSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  /**
   * One match. With abuser=1, after Confirm, the filled in abuser entry is on top.
   */
  public function actionView($id, $abuser = 0)
  {
    $model = $this->findMatch($id);
    return $this->render('view', [
      'model' => $model,
      'abuser' => (bool)$abuser,
      'sessions' => AuditSession::find()->where(['bundle' => $model->bundleList])->orderBy(['started_at' => SORT_ASC, 'id' => SORT_ASC])->all(),
    ]);
  }

  /**
   * Open the next unreviewed match that is not skipped.
   */
  public function actionNext()
  {
    $match = AuditMatch::nextInQueue((array)Yii::$app->session->get('audit-match-skipped', []));
    if ($match === null) {
      Yii::$app->session->setFlash('info', 'There are no more matches to review.');
      return $this->redirect(['index']);
    }
    return $this->redirect(['view', 'id' => $match->id]);
  }

  public function actionSkip($id)
  {
    $skip = (array)Yii::$app->session->get('audit-match-skipped', []);
    $skip[] = (int)$id;
    Yii::$app->session->set('audit-match-skipped', $skip);
    return $this->redirect(['next']);
  }

  /**
   * Save the decision posted as status. Nothing is saved when the match changed since the page
   * was shown (updated posted back), so a session nobody saw is not marked reviewed.
   */
  public function actionDecide($id)
  {
    $model = $this->findMatch($id);
    $status = (string)Yii::$app->request->post('status');
    if (!isset(self::DECISIONS[$status])) {
      throw new BadRequestHttpException('Invalid decision.');
    }
    if ((string)Yii::$app->request->post('updated') !== (string)$model->updated_at) {
      Yii::$app->session->setFlash('error', 'This match changed, nothing was saved. Look at it again.');
      return $this->redirect(['view', 'id' => $model->id]);
    }
    $model->updateAttributes(['review_status' => $status]);
    if ($status === 'confirmed') {
      return $this->redirect(['view', 'id' => $model->id, 'abuser' => 1]);
    }
    Yii::$app->session->setFlash('success', 'Match ' . $model->id . ': dismissed.');
    return $this->redirect(['next']);
  }

  /**
   * Save the abuser entry of the entry page, then open the next match.
   */
  public function actionAttach($id)
  {
    $model = $this->findMatch($id);
    $req = Yii::$app->request;
    $player = Player::findOne((int)$req->post('player'));
    if ($player === null) {
      Yii::$app->session->setFlash('error', 'Player not found.');
      return $this->redirect(['view', 'id' => $model->id, 'abuser' => 1]);
    }
    $abuser = Abuser::fromAudit($model, 'audit_match', $player->id, (string)$req->post('title'), (string)$req->post('body'));
    if (!$abuser->save()) {
      Yii::$app->session->setFlash('error', implode(' ', $abuser->getErrorSummary(true)));
      return $this->redirect(['view', 'id' => $model->id, 'abuser' => 1]);
    }
    Yii::$app->session->setFlash('success', 'Added abuser entry #' . $abuser->id . ' for ' . $player->username . '.');
    return $this->redirect(['next']);
  }

  /**
   * Delete from the database the matches of the filters of the list, on all its pages. A match that
   * is still found comes back at the next audit/compare. Refused when the filters match all of them.
   */
  public function actionDeleteFiltered()
  {
    $filters = Yii::$app->request->post('AuditMatchSearch', []);
    $filters = is_array($filters) ? $filters : [];
    $back = ['index', 'AuditMatchSearch' => $filters];
    $ids = (new AuditMatchSearch())->matching(['AuditMatchSearch' => $filters])->select('m.id')->column();
    if (count($ids) === (int)AuditMatch::ofPlayers()->count()) {
      Yii::$app->session->setFlash('error', 'The filters match all the matches, they cannot all be deleted.');
      return $this->redirect($back);
    }
    AuditMatch::deleteAll(['id' => $ids]);
    Yii::$app->session->setFlash('success', count($ids) . ' match(es) deleted.');
    return $this->redirect($back);
  }
}
