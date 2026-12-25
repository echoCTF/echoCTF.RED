<?php

namespace app\modules\frontend\controllers;

use Yii;
use app\modules\frontend\models\Player;
use app\modules\frontend\models\Grouping;
use app\modules\frontend\models\Team;
use app\modules\frontend\models\TeamPlayer;
use app\modules\frontend\models\PlayerSsl;
use app\modules\frontend\models\PlayerSuspend;
use app\modules\frontend\models\PlayerSearch;
use app\modules\settings\models\Sysconfig;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\data\ActiveDataProvider;
use app\modules\activity\models\PlayerDisconnectQueue;

/**
 * PlayerController implements the CRUD actions for Player model.
 */
class PlayerController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return ArrayHelper::merge([
      'access' => [
        'class' => \yii\filters\AccessControl::class,
        'rules' => [
          '00filtered-actions' => [
            'actions' => ['mail', 'approve', 'reject', 'export', 'notify', 'set-deleted', 'set-suspended', 'disconnect-vpn', 'generate-ssl', 'ajax-search', 'mail-filtered'],
            'allow' => true,
            'roles' => ['@'],
          ]
        ],
      ],

      'rules' => [
        'class' => 'yii\filters\AjaxFilter',
        'only' => ['ajax-search']
      ],
      'verbs' => [
        'class' => VerbFilter::class,
        'actions' => [
          'activate' => ['POST'],
          'generate-ssl' => ['POST'],
          'disconnect-vpn' => ['POST'],
          'clear-verification-token' => ['POST'],
          'clear-vpn' => ['POST'],
          'delete' => ['POST'],
          'ban' => ['POST'],
          'ban-filtered' => ['POST'],
          'delete-filtered' => ['POST'],
          'delete-domain' => ['POST'],
          'reset-playdata' => ['POST'],
          'reset-authkey' => ['POST'],
          'reset-activkey' => ['POST'],
          'reset-player-progress' => ['POST'],
          'toggle-academic' => ['POST'],
          'toggle-active' => ['POST'],
          'toggle-bandwidth' => ['POST'],
          'approve' => ['POST'],
          'reject' => ['POST'],
          'set-deleted' => ['POST'],
          'set-suspended' => ['POST'],
          'set-password' => ['POST'],
          'mail' => ['POST'],
          'mail-filtered' => ['POST'],
        ],
      ],
    ], parent::behaviors());
  }
  public function actions()
  {
    $actions = parent::actions();
    $actions['export']['class'] = 'app\modules\frontend\actions\player\ExportAction';
    $actions['import']['class'] = 'app\modules\frontend\actions\player\ImportAction';
    $actions['ban']['class'] = 'app\modules\frontend\actions\player\BanAction';
    $actions['mail']['class'] = 'app\modules\frontend\actions\player\MailAction';
    $actions['reset-player-progress']['class'] = 'app\modules\frontend\actions\player\ResetPlayerProgressAction';
    $actions['reset-playdata']['class'] = 'app\modules\frontend\actions\player\ResetPlaydataAction';
    return $actions;
  }

  /**
   * Lists all Player models.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new PlayerSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }
  /**
   * Clear verification token for player
   * @return mixed
   */
  public function actionClearVerificationToken($id)
  {
    $model = $this->findModel($id);
    \app\modules\frontend\models\PlayerToken::deleteAll(['player_id' => $model->id, 'type' => 'email_verification']);
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Lists all Profile models that fail validation.
   * @return mixed
   */
  public function actionFailValidation()
  {
    $_ids = [];
    $allRecords = Player::find()->where(['status' => 10])->all();
    foreach ($allRecords as $p) {
      $p->scenario = 'validator';
      if (!$p->validate()) {
        $_ids[] = $p->id;
      }
    }
    $query = Player::find();

    $dataProvider = new ActiveDataProvider([
      'query' => $query,
    ]);
    $query->where(['in', 'id', $_ids]);

    return $this->render('fail-validation', [
      'dataProvider' => $dataProvider,
    ]);
  }

  public function actionOvpn(int $id)
  {
    $model = $this->findModel($id);
    if ($model->playerSsl === null) {
      \Yii::$app->session->addFlash('warning', \Yii::t('app', "No SSL record exists for this player."));
      return $this->goBack();
    }
    // bring the first available VPN client template
    $template = \app\modelscli\VpnTemplate::findOne(['active' => true, 'visible' => true, 'client' => true]);
    $content = $this->renderPhpContent("?>" . $template->content, ['model' => $model->playerSsl]);
    \Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
    \Yii::$app->response->content = $content;
    \Yii::$app->response->setDownloadHeaders($model->username . '.ovpn', 'application/octet-stream', false, strlen($content));
    \Yii::$app->response->send();
    return $this->goBack();
  }



  public function actionGraphs()
  {
    $dataProvider = Yii::$app->db->createCommand("select count(*) as registrations,count(if(active=1,1,0)) as activations,date(created) as dateindex from player group by date(created) ORDER BY date(created) ASC")->queryAll();
    $treasures = Yii::$app->db->createCommand("select count(*) as claims,date(ts) as dateindex from player_treasure group by date(ts) ORDER BY date(ts) ASC")->queryAll();
    $categories = [];
    $registrations = [];
    $activations = [];
    $claims = [];
    $dates = [];
    foreach ($dataProvider as $key => $rec) {
      $categories[] = $rec['dateindex'];
      $registrations[] = intval(@$rec['registrations']);
      $activations[] = intval(@$rec['activations']);
    }
    foreach ($treasures as $key => $rec) {
      $dates[] = $rec['dateindex'];
      $claims[] = intval(@$rec['claims']);
    }
    return $this->render('graphs', [
      'registrations' => $registrations,
      'categories' => $categories,
      'claims' => $claims,
      'claimDates' => $dates
    ]);
  }

  /**
   * Displays a single Player model.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    return $this->render('view', [
      'model' => $this->findModel($id),
    ]);
  }

  /**
   * Creates a new Player model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return mixed
   */
  public function actionCreate()
  {
    $model = new Player();
    $model->scenario = "create";
    if ($model->load(Yii::$app->request->post())) {
      $trans = Yii::$app->db->beginTransaction();
      try {
        if ($model->saveNewPlayer() !== false) {
          if (!$model->completeRegistration()) {
            throw new \Exception(implode(", ", $model->getErrorSummary(true)));
          }
          $trans->commit();
          $this->warnGroupingLimit($model);
          return $this->redirect(['view', 'id' => $model->id]);
        }
        if (!$model->hasErrors()) {
          throw new \Exception(Yii::t('app', 'Failed to save new player.'));
        }
        $trans->rollBack();
      } catch (\Throwable $e) {
        $trans->rollBack();
        \Yii::$app->getSession()->setFlash('error', Yii::t('app', 'Failed to create player. {exception}', ['exception' => Html::encode($e->getMessage())]));
      }
    }
    return $this->render('create', [
      'model' => $model,
    ]);
  }


  /**
   * Updates an existing Player model.
   * If update is successful, the browser will be redirected to the 'view' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);

    if ($model->load(Yii::$app->request->post()) && $model->save()) {
      $this->warnGroupingLimit($model);
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('update', [
      'model' => $model,
    ]);
  }

  /**
   * Warns the admin when the grouping that was set on the player is over its
   * limit (Frontend, Grouping Limits).
   * @param Player $model
   */
  protected function warnGroupingLimit($model)
  {
    $warning = \app\modules\frontend\models\GroupingLimit::warningFor($model->academic);
    if ($warning !== null) {
      Yii::$app->session->addFlash('warning', Html::encode($warning));
    }
  }

  /**
   * Deletes an existing Player model.
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {

    if (($model = Player::findOne($id)) !== null && $model->delete() !== false)
      Yii::$app->session->setFlash('success', Yii::t('app', 'Player [{username}] deleted.', ['username' => Html::encode($model->username)]));
    else
      Yii::$app->session->setFlash('error', Yii::t('app', 'Player deletion failed.'));
    return $this->redirect(['index']);
  }

  /**
   * Activate player, set status = 10, active = 1 and monthly = 0
   * If successful, the browser will be redirected to the 'index' page.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionActivate($id)
  {
    if (\Yii::$app->sys->player_require_approval === true)
      $updateAttributes = ['status' => 10, 'active' => 1, 'approval' => 3];
    else
      $updateAttributes = ['status' => 10, 'active' => 1];
    $connection = Yii::$app->db;
    $transaction = $connection->beginTransaction();
    try {
      $monthlyscore = \app\modules\activity\models\PlayerScoreMonthly::find()->where('dated_at=EXTRACT(YEAR_MONTH FROM NOW())')->andWhere(['player_id' => $id]);
      $model = Player::findOne($id);
      $oldStatus = $model !== null ? $model->status : null;
      if ($model !== null && $model->updateAttributes($updateAttributes)) {
        if (!$model->saveWithSsl()) {
          throw new \Exception(implode(", ", $model->getErrorSummary(true)));
        }
        if ($oldStatus === Player::STATUS_INACTIVE) {
          $model->trigger(Player::NEW_PLAYER);
        }

        if ($monthlyscore->one() !== null) $monthlyscore->one()->delete();
        \app\modules\frontend\models\PlayerSuspend::deleteAll(['player_id' => $id]);
        \app\modules\frontend\models\Profile::updateAll(['updated_at' => new \yii\db\Expression('NOW()')], ['player_id' => $id]);
        Yii::$app->session->setFlash('success', Yii::t('app', 'Player [{username}] activated.', ['username' => Html::encode($model->username)]));
      } else {
        Yii::$app->session->setFlash('error', Yii::t('app', 'Player activation failed.'));
      }
      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();
      Yii::$app->session->setFlash('error', $e->getMessage());
    }

    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }


  /**
   * Set Deleted status on an existing Player model.
   *
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionSetDeleted($id)
  {
    $updateAttributes = [
      'status' => Player::STATUS_DELETED,
      'active' => 0,
    ];

    if (Yii::$app->sys->player_require_approval === true) {
      $updateAttributes['approval'] = 3;
    }

    $connection = Yii::$app->db;
    $transaction = $connection->beginTransaction();

    try {
      if (
        ($model = Player::findOne($id)) !== null
        && $model->updateAttributes($updateAttributes)
      ) {
        Grouping::deleteOwned($model->id);
        $model->endSubscription();
        Yii::$app->session->setFlash(
          'success',
          Yii::t(
            'app',
            'Player [{username}] status set to deleted.',
            ['username' => Html::encode($model->username)]
          )
        );
      } else {
        Yii::$app->session->setFlash(
          'error',
          Yii::t('app', 'Player setting deletion flag failed.')
        );
      }

      $transaction->commit();
    } catch (\Throwable $e) {
      $transaction->rollBack();

      Yii::$app->session->setFlash('error', $e->getMessage());
    }

    return $this->goBack(
      !empty(Yii::$app->request->referrer)
        ? Yii::$app->request->referrer
        : null
    );
  }

  /**
   * Set Suspended status on an existing Player model.
   *
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionSetSuspended($id)
  {
    $model = new PlayerSuspend();
    $model->load(Yii::$app->request->post());
    $model->player_id = $id;

    if ($model->suspend()) {
      Yii::$app->session->setFlash(
        'success',
        Yii::t('app', 'Player [{username}] status set to suspended.', [
          'username' => Html::encode($model->player->username),
        ])
      );
    } else {
      Yii::$app->session->setFlash(
        'error',
        Yii::t('app', 'Player setting suspension flag failed.') . ' ' . Html::encode(implode(' ', $model->getErrorSummary(true)))
      );
    }

    return $this->goBack(
      !empty(Yii::$app->request->referrer)
        ? Yii::$app->request->referrer
        : null
    );
  }
  /**
   * Changes the password of a player and regenerates the player authKey
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionSetPassword($id)
  {
    $model = $this->findModel($id);
    $model->new_password = (string) Yii::$app->request->post('new_password');
    if ($model->new_password === '') {
      Yii::$app->session->setFlash('error', Yii::t('app', 'The new password cannot be empty.'));
    } else {
      $model->auth_key = "";
      if ($model->save()) {
        Yii::$app->session->setFlash('success', Yii::t('app', 'Player [{username}] password changed and auth_key regenerated.', ['username' => Html::encode($model->username)]));
      } else {
        Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to change the player password.') . ' ' . Html::encode(implode(' ', $model->getErrorSummary(true))));
      }
    }

    return $this->redirect(Yii::$app->request->referrer ?? ['index']);
  }
  /**
   * Regenerates a player authKey
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionResetAuthkey($id)
  {
    $model = $this->findModel($id);
    $model->auth_key = "";
    if ($model->save()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Player auth_key regenerated'));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to reset player auth_key'));
    }

    return $this->redirect(Yii::$app->request->referrer ?? ['index']);
  }
  /**
   * Empty a players activKey
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionResetActivkey($id)
  {
    $model = $this->findModel($id);

    if ($model->updateAttributes(['activkey' => null])) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Player activkey emptied'));
    } else {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to empty player activkey'));
    }

    return $this->redirect(Yii::$app->request->referrer ?? ['index']);
  }

  /**
   * Toggles an existing Player academic flag model.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionToggleAcademic($id)
  {
    $trans = Yii::$app->db->beginTransaction();
    try {
      $model = $this->findModel($id);
      $model->updateAttributes(['academic' => \app\modules\frontend\models\Grouping::nextId($model->academic)]);
      if ($model->teamPlayer !== NULL) {
        $model->teamPlayer->delete();
      }

      if ($model->team !== null) {
        $model->team->delete();
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', 'User [{username}] academic set to {academic}', ['username' => Html::encode($model->username), 'academic' => Html::encode($model->academic)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to toggle academic flag for player'));
    }

    return $this->redirect(Yii::$app->request->referrer ?? ['index']);
  }

  /**
   * Toggles an existing Player academic flag model.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionToggleActive($id)
  {
    $trans = Yii::$app->db->beginTransaction();
    try {
      $model = $this->findModel($id);
      $model->updateAttributes(['active' => !$model->active]);
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', 'User [{username}] active set to {status}', ['username' => Html::encode($model->username), 'status' => Html::encode($model->active)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to toggle active flag for player'));
    }

    return $this->redirect(['index']);
  }

  /**
   * Toggles whether the VPN bandwidth of a player is recorded.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionToggleBandwidth($id)
  {
    $model = $this->findModel($id);
    try {
      if ($model->bandwidthExclusion !== null) {
        $model->bandwidthExclusion->delete();
        Yii::$app->session->setFlash('success', Yii::t('app', 'Bandwidth recording enabled for player [{username}].', ['username' => Html::encode($model->username)]));
      } else {
        (new \app\modules\frontend\models\PlayerBandwidthExclusion(['player_id' => $model->id]))->save(false);
        Yii::$app->session->setFlash('success', Yii::t('app', 'Bandwidth recording disabled for player [{username}].', ['username' => Html::encode($model->username)]));
      }
    } catch (\Throwable $e) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to toggle bandwidth recording for player [{username}] [{exception}]', ['username' => Html::encode($model->username), 'exception' => Html::encode($e->getMessage())]));
    }

    return $this->redirect(Yii::$app->request->referrer ?? ['index']);
  }

  /**
   * Approve player registration.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionApprove($id)
  {
    $trans = Yii::$app->db->beginTransaction();
    try {
      $model = $this->findModel($id);
      $model->updateAttributes(['approval' => 1]);
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', 'Player [{username}] registration approved.', ['username' => Html::encode($model->username)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to approve player [{username}] registration [{exception}]', ['username' => Html::encode($model->username), 'exception' => Html::encode($e->getMessage())]));
    }

    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Reject player registration.
   * @param integer $id
   * @return mixed
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionReject($id)
  {
    $trans = Yii::$app->db->beginTransaction();
    try {
      $model = $this->findModel($id);
      $model->updateAttributes(['approval' => 3]);
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', 'Player [{username}] registration rejected.', ['username' => Html::encode($model->username)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to reject player [{username}] registration.', ['username' => Html::encode($model->username)]));
    }

    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  public function actionGenerateSsl($id)
  {
    $player = $this->findModel($id);
    $ps = $player->playerSsl;
    if (!$ps) {
      $ps = new PlayerSsl;
      $ps->player_id = $player->id;
    }

    $ps->generate();
    if ($ps->save()) {
      Yii::$app->session->setFlash('success', Yii::t('app', "SSL Keys regenerated."));
      return $this->redirect(['/frontend/player/index']);
    }
    Yii::$app->session->setFlash('error', Yii::t('app', "Something went wrong with the SSL keys regeneration."));
    return $this->redirect(['/frontend/player/index']);
  }

  public function actionBanFiltered()
  {
    $searchModel = new PlayerSearch();
    $query = $searchModel->search(['PlayerSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    if (intval($query->count) === intval(Player::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Not allowed to ban all players. Please use the filters to limit the number of players to be banned.'));
      return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      foreach ($query->getModels() as $q)
        if ($q->ban() === false)
          $counter--;

      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Users banned', ['counter' => intval($counter)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to ban users'));
    }
    return $this->redirect(['index']);
  }

  public function actionDeleteFiltered()
  {
    $searchModel = new PlayerSearch();
    $query = $searchModel->search(['PlayerSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    if (intval($query->count) === intval(Player::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to delete all the records. Use the <b>Reset All player data</b> operation instead.'));
      return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      foreach ($query->getModels() as $q)
        if ($q->delete() === false)
          $counter--;
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Users deleted', ['counter' => intval($counter)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete users'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Clear VPN related data for a given user
   * @param integer $id The player ID
   * @throws NotFoundHttpException if the player id cannot be found
   */
  public function actionClearVpn($id)
  {
    $player = $this->findModel($id);
    if ($player->last->resetVPN()) {
      \Yii::$app->session->addFlash('success', \Yii::t('app', "Player VPN details cleared"));
    } else {
      \Yii::$app->session->addFlash('error', \Yii::t('app', "Player VPN details failed to clear"));
    }

    return $this->redirect(['index']);
  }

  /**
   * Disconnect VPN player session
   * @param integer $id The player ID
   * @throws NotFoundHttpException if the player id cannot be found
   */
  public function actionDisconnectVpn($id)
  {
    $player = $this->findModel($id);
    if ($player->disconnectQueue === null) {
      $dq = new PlayerDisconnectQueue();
      $dq->player_id = $player->id;
      if ($dq->save()) {
        \Yii::$app->session->addFlash('success', \Yii::t('app', "Queued player disconnect request."));
      }
    } else
      \Yii::$app->session->addFlash('warning', \Yii::t('app', "There is already a queued disconnect request."));

    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Reject all filtered results
   */
  public function actionRejectFiltered()
  {
    $searchModel = new PlayerSearch();
    $query = $searchModel->search(['PlayerSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    if (intval($query->count) === intval(Player::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to reject all the records.'));
      return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      foreach ($query->getModels() as $q) {
        $q->approval = 3;
        $q->save();
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Players rejected', ['counter' => intval($counter)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to reject users'));
    }
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Approve all filtered results
   */
  public function actionApproveFiltered()
  {
    $searchModel = new PlayerSearch();
    $query = $searchModel->search(['PlayerSearch' => Yii::$app->request->post()]);
    $query->pagination = false;
    if (intval($query->count) === intval(Player::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to approve all the records.'));
      return $this->redirect(['index']);
    }

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      foreach ($query->getModels() as $q) {
        $q->approval = 1;
        $q->save();
      }
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Players approved', ['counter' => intval($counter)]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to approve users'));
    }
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Mail all filtered results
   */
  public function actionMailFiltered()
  {
    $searchModel = new PlayerSearch();
    $query = $searchModel->search(['PlayerSearch' => Yii::$app->request->post()]);
    $query->query->innerJoinWith('emailToken', false);
    $query->query->andFilterWhere(['IS NOT', 'emailToken.token', NULL]);
    $query->query->andFilterWhere([
      'player.approval' => [1, 3],
    ]);
    $query->pagination = false;
    //$query->pagination = ['pageSize' => 5];
    if (intval($query->count) === intval(Player::find()->count())) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You have attempted to mail all the players.'));
      return $this->redirect(['index']);
    }
    $approved = $rejected = 0;
    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = $query->count;
      foreach ($query->getModels() as $q) {
        if ($q->approval == 1)
          $approved++;
        elseif ($q->approval == 3)
          $rejected++;
        Yii::$app->runAction('frontend/player/mail', ['id' => $q->id]);
      }
      $trans->commit();

      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] total Players mailed [{approved} approved/{rejected} rejected]', ['counter' => intval($counter), 'approved' => $approved, 'rejected' => $rejected]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to mail users'));
    }
    return $this->goBack((!empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null));
  }

  /**
   * Deletes all players from the given domain
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDeleteDomain($domain)
  {
    $trans = \Yii::$app->db->beginTransaction();
    try {
      $condition = [
        'AND',
        ['status' => 10],
        ['=', new \yii\db\Expression("SUBSTRING_INDEX(email,'@',-1)"), $domain]
      ];
      // deleteAll() does not run Player::beforeDelete() and afterDelete()
      foreach (\app\modules\sales\models\PlayerSubscription::find()->where(['player_id' => Player::find()->select('id')->where($condition)])->all() as $subscription) {
        $subscription->cancelAtPeriodEnd();
      }
      foreach (Grouping::find()->where(['player_id' => Player::find()->select('id')->where($condition)])->all() as $grouping) {
        $grouping->delete();
      }
      $records = Player::deleteAll($condition);

      $trans->commit();
      \Yii::$app->getSession()->setFlash('success', Yii::t('app', '{records,plural,=0{No players found} =1{Deleted one player} other{Deleted # players}}', ['records' => $records]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      \Yii::$app->getSession()->setFlash('error', Yii::t('app', 'Failed to delete players. {exception}', ['exception' => Html::encode($e->getMessage())]));
    }
    return $this->goBack((
      !empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null
    ));
  }

  /**
   * Finds the Player model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param integer $id
   * @return Player the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function findModel($id, $presence = false)
  {
    $query = $presence ? Player::find()->withPresence() : Player::find();
    if (($model = $query->andWhere(['id' => $id])->one()) !== null) {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }

  public function actionAjaxSearch($term, $load = false, $active = null, $status = null)
  {
    \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
    $results = [];
    if (Yii::$app->request->isAjax) {
      $pq = Player::find()->select(['id', 'username', 'email', 'status'])->where(['=', 'id', $term]);
      if ($active !== null && $status !== null) {
        $pq->andWhere(['status' => $status, 'active' => $active]);
      }
      if ($load === false) {
        $pq->orWhere(['like', 'username', $term]);
      }
      $results = array_values(ArrayHelper::map(
        $pq->all(),
        'id',
        function ($model) {
          return [
            'id' => $model->id,
            'pid' => $model->profile->id,
            'label' => sprintf("(id: %d / pid: %d) %s <%s>%s", $model->id, $model->profile->id, $model->username, $model->email, $model->status === 10 ? '' : ' (inactive)'),
          ];
        }
      ));
    }
    return $results;
  }

  public function actionNotify($id)
  {
    $model = $this->findModel($id, true);
    $notificationModel = new \app\modules\activity\models\Notification();
    if (Yii::$app->request->isPost) {
      Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
      $ovpn = boolval(Yii::$app->request->post('Notification')['ovpn'] ?? 0);
      $online = boolval(Yii::$app->request->post('Notification')['online'] ?? 0);
      $notificationModel->load(Yii::$app->request->post());

      if ($notificationModel->validate()) {
        $status = ['status' => 'success', 'message' => "Notified [" . $model->username . "]"];
        if ($this->notifyLogic($model, $notificationModel, $ovpn, $online) !== NULL) {
          Yii::$app->session->addFlash('success', "Notified [" . $model->username . "].");
        } else {
          $status = ['status' => 'error', 'message' => "Player [" . $model->username . "] not notified due to filters."];
          Yii::$app->session->addFlash('warning', "Player [" . $model->username . "] not notified due to filters.");
        }
        return $status;
      }
      Yii::$app->session->addFlash('error', implode(", ", $notificationModel->getErrors()));
      return ['status' => 'error', 'message' => "Failed to validate."];
    }
    return trim($this->renderAjax('//common/_notify', [
      'model' => $model,
      'notificationModel' => $notificationModel,
    ]));
  }

  private function notifyLogic($player, $notificationModel, $ovpn = false, $online = false)
  {
    if ($ovpn && $player->playerLast->vpn_local_address === null)
      return null;
    if ($online && !boolval($player->online))
      return null;
    return $player->notify($notificationModel->category, $notificationModel->title, $notificationModel->body);
  }
}
