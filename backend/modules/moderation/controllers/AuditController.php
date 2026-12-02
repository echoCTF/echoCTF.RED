<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use app\components\AuditBundle;
use app\modules\frontend\models\Player;
use app\modules\moderation\models\Abuser;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditSessionSearch;

/**
 * Review of the ctf-audit session bundles imported by `backend audit/import`.
 * The web interface only reads the bundle files, it never runs the audit tools.
 */
class AuditController extends \app\components\BaseController
{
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
          'review' => ['POST'],
          'attach' => ['POST'],
        ],
      ],
    ]);
  }

  protected function findModel($id)
  {
    if (($model = AuditSession::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested session does not exist.');
    }
    return $model;
  }

  public function actionIndex()
  {
    $searchModel = new AuditSessionSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  public function actionView($id)
  {
    $model = $this->findModel($id);
    $dir = AuditBundle::chrootPath() . '/' . $model->bundle;
    $cache = AuditBundle::chrootCacheDir($model->bundle);

    $casts = [];
    $others = [];
    if (is_dir($cache)) {
      foreach (scandir($cache) as $n) {
        if (!AuditBundle::validArtifactName($n)) {
          continue;
        }
        if (substr($n, -5) === '.cast') {
          $casts[] = $n;
        } elseif ($n !== 'timeline.txt') {
          $others[] = $n;
        }
      }
    }
    $timeline = is_file($cache . '/timeline.txt') ? (string)file_get_contents($cache . '/timeline.txt') : null;

    return $this->render('view', [
      'model' => $model,
      'commands' => AuditBundle::execList($dir),
      'casts' => $casts,
      'others' => $others,
      'timeline' => $timeline,
    ]);
  }

  /**
   * Stream a converted replay file. The session is looked up by id and the file name must be one
   * the converter produces, so no request value is used as a path.
   */
  public function actionArtifact($id, $name)
  {
    $model = $this->findModel($id);
    if (!AuditBundle::validArtifactName($name)) {
      throw new NotFoundHttpException('File not found.');
    }
    $file = AuditBundle::chrootCacheDir($model->bundle) . '/' . $name;
    if (!is_file($file)) {
      throw new NotFoundHttpException('File not found.');
    }
    if (substr($name, -5) === '.cast') {
      return Yii::$app->response->sendFile($file, $name, ['inline' => true, 'mimeType' => 'application/x-asciicast']);
    }
    return Yii::$app->response->sendFile($file, $model->bundle . '-' . $name, ['mimeType' => 'application/octet-stream']);
  }

  public function actionReview($id)
  {
    $model = $this->findModel($id);
    $status = (string)Yii::$app->request->post('review_status');
    if (!isset(AuditSession::REVIEW_STATUSES[$status])) {
      throw new \yii\web\BadRequestHttpException('Invalid review status.');
    }
    $model->review_status = $status;
    $model->save(false);
    Yii::$app->session->setFlash('success', 'Review status saved.');
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * Record the session as an abuser entry of a player.
   */
  public function actionAttach($id)
  {
    $model = $this->findModel($id);
    $req = Yii::$app->request;
    $who = trim((string)$req->post('player'));
    $player = $who === '' ? null : (ctype_digit($who) ? Player::findOne((int)$who) : Player::findOne(['username' => $who]));
    if ($player === null) {
      Yii::$app->session->setFlash('error', 'Player not found.');
      return $this->redirect(['view', 'id' => $model->id]);
    }
    $abuser = new Abuser([
      'player_id' => $player->id,
      'title' => trim((string)$req->post('title')) ?: 'Audit session ' . $model->bundle,
      'body' => (string)$req->post('body'),
      'reason' => 'audit_session',
      'model' => 'audit_session',
      'model_id' => $model->id,
    ]);
    if ($abuser->save()) {
      Yii::$app->session->setFlash('success', 'Added abuser entry #' . $abuser->id . ' for ' . $player->username . '.');
    } else {
      Yii::$app->session->setFlash('error', implode(' ', $abuser->getErrorSummary(true)));
    }
    return $this->redirect(['view', 'id' => $model->id]);
  }
}
