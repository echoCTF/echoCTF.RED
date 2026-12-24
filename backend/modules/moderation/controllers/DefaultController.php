<?php

namespace app\modules\moderation\controllers;

use Yii;
use app\modules\frontend\models\Player;
use app\modules\frontend\models\Team;
use app\modules\frontend\models\TeamPlayer;
use app\modules\frontend\models\PlayerSsl;
use app\modules\frontend\models\PlayerSearch;
use app\modules\settings\models\Sysconfig;
use app\modules\activity\models\StreamSearch;
use app\modules\activity\models\PlayerLastSearch;
use yii\base\UserException;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\data\ActiveDataProvider;
use yii\filters\VerbFilter;

class DefaultController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'verbs' => [
        'class' => VerbFilter::class,
        'actions' => [
          'delete-filtered' => ['POST'],
          'ban-filtered' => ['POST'],
          'zero-headshot' => ['POST'],
          'notify-spammy' => ['POST'],
        ],
      ],
    ]);
  }

  /**
   * Lists all Players with zero points and activated writeups.
   * @return mixed
   */
  public function actionIndex()
  {
    $searchModel = new PlayerSearch();
    $dataProvider = $searchModel->zeroPointWiteupsActivatedSearch(\Yii::$app->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Deletes the currently filtered writeup hoarders.
   * @return mixed
   */
  public function actionDeleteFiltered()
  {
    $searchModel = new PlayerSearch();
    $dataProvider = $searchModel->zeroPointWiteupsActivatedSearch(['PlayerSearch' => Yii::$app->request->post()]);
    $dataProvider->pagination = false;

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = 0;
      foreach ($dataProvider->getModels() as $player)
        if ($player->delete() !== false)
          $counter++;
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Users deleted', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to delete users'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Deletes and bans the currently filtered writeup hoarders.
   * @return mixed
   */
  public function actionBanFiltered()
  {
    $searchModel = new PlayerSearch();
    $dataProvider = $searchModel->zeroPointWiteupsActivatedSearch(['PlayerSearch' => Yii::$app->request->post()]);
    $dataProvider->pagination = false;

    $trans = Yii::$app->db->beginTransaction();
    try {
      $counter = 0;
      foreach ($dataProvider->getModels() as $player)
        if ($player->ban())
          $counter++;
      $trans->commit();
      Yii::$app->session->setFlash('success', Yii::t('app', '[<code><b>{counter}</b></code>] Users banned', ['counter' => $counter]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to ban users'));
    }
    return $this->redirect(['index']);
  }

  /**
   * Lists stream entries with estimated lag from their previous entry.
   * @return mixed
   */
  public function actionStreamLag()
  {
    $searchModel = new StreamSearch();
    $dataProvider = $searchModel->searchWithLag(\Yii::$app->request->queryParams);

    return $this->render('stream-lag', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Lists stream entries with estimated lag from their previous entry.
   * @return mixed
   */
  public function actionDuplicateSignupIps()
  {
    $searchModel = new PlayerLastSearch();
    $dataProvider = $searchModel->searchDuplicateSignupIps(\Yii::$app->request->queryParams);

    return $this->render('duplicate-signup-ips', [
      'dataProvider' => $dataProvider,
      'searchModel' => $searchModel,
    ]);
  }

  /**
   * Lists clusters of headshots on the same target (per day, week or burst).
   * @return mixed
   */
  public function actionHeadshotClusters()
  {
    $searchModel = new \app\modules\moderation\models\HeadshotClusterSearch();
    $dataProvider = $searchModel->search(\Yii::$app->request->queryParams);

    return $this->render('headshot-clusters', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Writeup relays found by shared IPs, one row per fake, beneficiary and target.
   * @return mixed
   */
  public function actionWriteupRelays()
  {
    return $this->writeupRelayReport(new \app\modules\moderation\models\WriteupRelayIpSearch(), 'writeup-relays');
  }

  /**
   * Writeup relay candidate treasure claims found by shared IPs, one row per claim.
   * @return mixed
   */
  public function actionWriteupRelayClaims()
  {
    return $this->writeupRelayReport(new \app\modules\moderation\models\WriteupRelayClaimSearch(), 'writeup-relay-claims');
  }

  /**
   * Writeup relays found by identity links (names, email, socials, referrals), scored.
   * @return mixed
   */
  public function actionWriteupRelayIdentities()
  {
    return $this->writeupRelayReport(new \app\modules\moderation\models\WriteupRelayIdentitySearch(), 'writeup-relay-identities');
  }

  /**
   * Players that scored on targets they sent no (or too little) traffic to.
   * @return mixed
   */
  public function actionClaimsWithoutTraffic()
  {
    return $this->writeupRelayReport(new \app\modules\moderation\models\ClaimsWithoutTrafficSearch(), 'claims-without-traffic');
  }

  /**
   * Headshots solved much faster than the target median and the player's usual pace.
   * @return mixed
   */
  public function actionFastSolves()
  {
    return $this->writeupRelayReport(new \app\modules\moderation\models\FastSolveSearch(), 'fast-solves');
  }

  /**
   * Zeroes the timer of a headshot flagged as a fast solve and records it in
   * the abuser table, so there is a trace of who was caught and on what.
   * The actual zeroing is Headshot::zero(), the same as activity/headshot/zero,
   * so the finding, treasure and headshot points of the target are zeroed on the stream
   * and the player and team scores are recalculated.
   * A zeroed timer also drops the solve from the fast solves report.
   * @param int $player_id
   * @param int $target_id
   * @return mixed
   */
  public function actionZeroHeadshot($player_id, $target_id)
  {
    $headshot = \app\modules\activity\models\Headshot::findOne(['player_id' => (int) $player_id, 'target_id' => (int) $target_id]);
    if ($headshot === null) {
      throw new \yii\web\NotFoundHttpException(\Yii::t('app', 'The headshot does not exist.'));
    }
    $back = \Yii::$app->request->referrer ?: ['fast-solves'];
    $oldTimer = (int) $headshot->timer;
    if ($oldTimer <= 0) {
      \Yii::$app->session->setFlash('warning', \Yii::t('app', 'This headshot timer is already zero.'));
      return $this->redirect($back);
    }

    $db = \Yii::$app->db;
    // median of the other untouched solves, for the record
    $median = $db->createCommand(
      'SELECT MEDIAN(timer) OVER () FROM headshot WHERE target_id = :t AND timer > 0 LIMIT 1',
      [':t' => $headshot->target_id]
    )->queryScalar();
    $median = $median === false || $median === null ? null : (int) round((float) $median);

    // finding, treasure and headshot points about to be zeroed on the stream, for the record
    $streamPoints = (int) round((float) $db->createCommand(
      "SELECT COALESCE(SUM(points), 0) FROM stream WHERE player_id = :p AND (
        (model = 'finding' AND model_id IN (SELECT id FROM finding WHERE target_id = :t))
        OR (model = 'treasure' AND model_id IN (SELECT id FROM treasure WHERE target_id = :t))
        OR (model = 'headshot' AND model_id = :t))",
      [':p' => $headshot->player_id, ':t' => $headshot->target_id]
    )->queryScalar());

    $message = trim((string) \Yii::$app->request->post('message'));
    $fmt = \Yii::$app->formatter;
    $playerName = $headshot->player->username;
    $targetName = $headshot->target->name;
    $body = sprintf(
      'Headshot timer of [%s] on target [%s] was zeroed by [%s] as a fast solve. Timer was %s (%d seconds)%s, solved at %s. %d finding, treasure and headshot points were zeroed on the stream.',
      Html::encode($playerName),
      Html::encode($targetName),
      Html::encode(\Yii::$app->user->identity->username ?? 'unknown'),
      $fmt->asDuration($oldTimer),
      $oldTimer,
      $median ? sprintf(', target median %s, %sx faster', $fmt->asDuration($median), number_format($median / $oldTimer, 1)) : '',
      $headshot->created_at,
      $streamPoints
    );
    if ($message !== '') {
      $body .= ' Moderator message: ' . Html::encode($message);
    }

    $trans = $db->beginTransaction();
    try {
      $abuser = new \app\modules\moderation\models\Abuser([
        'player_id' => $headshot->player_id,
        'title' => 'Fast solve, headshot timer zeroed',
        'body' => $body,
        'reason' => 'fast_solve_zeroed',
        'model' => 'headshot',
        'model_id' => $headshot->target_id,
        'points' => 0,
        'resolved' => true,
      ]);
      if (!$abuser->save()) {
        throw new \yii\base\UserException(implode(' ', $abuser->getErrorSummary(true)));
      }
      // after the abuser entry, repopulate_team_stream inside zero() commits implicitly
      $headshot->zero($message);
      if (\Yii::$app->request->post('notify')) {
        $headshot->player->notify('swal:error', 'Headshot and points zeroed out!!!', 'Your timer and points for the headshot on target ' . $targetName . ' have been zeroed out. Feel free to contact the moderators for any clarification as to why this happened.');
      }
      $trans->commit();
      \Yii::$app->session->setFlash('success', \Yii::t('app', 'Zeroed the headshot of [{player}] on [{target}], {points} stream points removed, logged as abuser entry #{id}.', [
        'points' => $streamPoints,
        'player' => Html::encode($playerName),
        'target' => Html::encode($targetName),
        'id' => $abuser->id,
      ]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      \Yii::error($e->getMessage());
      \Yii::$app->session->setFlash('error', \Yii::t('app', 'Failed to zero the headshot: {error}', ['error' => Html::encode($e->getMessage())]));
    }
    return $this->redirect($back);
  }

  /**
   * Renders one of the writeup relay reports.
   * @param \app\modules\moderation\models\WriteupRelaySearch $searchModel
   * @param string $view
   * @return mixed
   */
  protected function writeupRelayReport($searchModel, $view)
  {
    try {
      $dataProvider = $searchModel->search(\Yii::$app->request->queryParams);
      $dataProvider->getModels(); // run it here so a database error shows as a flash, not a broken page
    } catch (\yii\db\Exception $e) {
      \Yii::error($e->getMessage());
      \Yii::$app->session->setFlash('error', \Yii::t('app', 'The report query failed: {error}', ['error' => Html::encode($e->getMessage())]));
      $dataProvider = new \yii\data\ArrayDataProvider(['allModels' => []]);
    }
    return $this->render($view, [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Resolves the hostname of a single IP for the duplicate signup IPs page.
   * Results are cached per IP since lookups can block for seconds.
   */
  public function actionReverseDns($ip)
  {
    \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
      throw new \yii\web\BadRequestHttpException('Invalid IP address.');
    }
    $host = \Yii::$app->cache->getOrSet('rdns:' . $ip, function () use ($ip) {
      $h = gethostbyaddr($ip);
      return $h === false ? $ip : $h;
    }, 86400);
    return ['ip' => $ip, 'host' => $host];
  }

  /**
   * Check mails for known spam and disposable hosters.
   * Renders the filter form first, and runs the validation scan with the
   * chosen filters once the form is submitted.
   */
  public function actionCheckSpammy()
  {
    $searchModel = new \app\modules\moderation\models\SpammyDomainSearch();
    $queryParams = \Yii::$app->request->queryParams;
    if (!isset($queryParams[$searchModel->formName()])) {
      return $this->render('check-spammy', [
        'searchModel' => $searchModel,
      ]);
    }

    return $this->render('spammy-domains', [
      'spammy' => $searchModel->scan($queryParams),
    ]);
  }

  /**
   * Deletes all players from the given domain
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionNotifySpammy($domain)
  {
    $trans = \Yii::$app->db->beginTransaction();
    try {
      $query = Player::find()->where([
        'AND',
        ['status' => 10],
        ['=', new \yii\db\Expression("SUBSTRING_INDEX(email,'@',-1)"), $domain]
      ]);
      foreach ($query->all() as $player) {
        $player->notify('swal:error', 'Email validation error!!!', 'Your email address seems to be failing our validation criteria. Please change email address if you want to keep your account.');
      }
      $trans->commit();
      \Yii::$app->getSession()->setFlash('success', Yii::t('app', '{records,plural,=0{No players found} =1{Notified one player} other{Notified # players}}', ['records' => $query->count()]));
    } catch (\Throwable $e) {
      $trans->rollBack();
      \Yii::$app->getSession()->setFlash('error', Yii::t('app', 'Failed to notify players. {exception}', ['exception' => Html::encode($e->getMessage())]));
    }
    return $this->goBack((
      !empty(Yii::$app->request->referrer) ? Yii::$app->request->referrer : null
    ));
  }

  public function actionIpCheck()
  {
    $ip      = Yii::$app->request->get('ip');
    $results = null;
    $error   = null;

    if ($ip !== null) {
      $cidr = null;
      if (empty($ip)) {
        $error = 'IP address is required.';
      } elseif (strpos($ip, '/') !== false) {
        $cidr = static::parseCidr($ip);
        if ($cidr === null) {
          $error = 'Invalid IPv4 CIDR.';
        }
      } elseif (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $error = 'Invalid IP address.';
      }

      if ($error === null) {
        $lastSearch   = new \app\modules\activity\models\PlayerLastSearch();
        $lastProvider = $lastSearch->search(Yii::$app->request->queryParams);
        $vpnSearch   = new \app\modules\activity\models\PlayerVpnHistorySearch();
        $vpnProvider = $vpnSearch->search(Yii::$app->request->queryParams);
        if ($cidr !== null) {
          // CIDR: network match against signup_ip / signin_ip / vpn_remote_address
          $lastProvider->query->andWhere([
            'or',
            static::cidrExpression('player_last.signup_ip', $cidr, 'last_su'),
            static::cidrExpression('player_last.signin_ip', $cidr, 'last_si'),
          ]);
          $vpnProvider->query->andWhere(static::cidrExpression('player_vpn_history.vpn_remote_address', $cidr, 'vpn'));
        } else {
          // last-seen: OR across signup_ip / signin_ip, LIKE against INET_NTOA()
          $lastProvider->query->andFilterWhere([
            'or',
            ['like', new \yii\db\Expression('INET_NTOA(signup_ip)'), $ip],
            ['like', new \yii\db\Expression('INET_NTOA(signin_ip)'), $ip],
          ]);
          $vpnProvider->query->andFilterWhere([
            'like',
            new \yii\db\Expression('INET_NTOA(vpn_remote_address)'),
            $ip,
          ]);
        }
        $lastProvider->pagination->pageSize  = 20;
        $lastProvider->pagination->pageParam = 'last-page';
        $lastProvider->sort->sortParam       = 'last-sort';

        $vpnProvider->pagination->pageSize  = 20;
        $vpnProvider->pagination->pageParam = 'vpn-page';
        $vpnProvider->sort->sortParam       = 'vpn-sort';

        $results = [
          'last-seen' => [
            'searchModel'  => $lastSearch,
            'dataProvider' => $lastProvider,
            'view'         => '@app/modules/frontend/views/player-last/index',
          ],
          'vpn' => [
            'searchModel'  => $vpnSearch,
            'dataProvider' => $vpnProvider,
            'view'         => '@app/modules/activity/views/player-vpn-history/index',
          ],
        ];
      }
    }

    return $this->render('ip-check', [
      'ip'      => $ip,
      'results' => $results,
      'error'   => $error,
    ]);
  }

  /**
   * Parses an IPv4 CIDR (eg 192.0.2.0/24)
   *
   * @param string $cidr
   * @return int[]|null [network, mask] as unsigned integers, null when invalid
   */
  protected static function parseCidr($cidr)
  {
    $parts = explode('/', $cidr, 2);
    if (count($parts) !== 2 || filter_var($parts[0], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false || !ctype_digit($parts[1]) || (int) $parts[1] > 32) {
      return null;
    }
    $prefix = (int) $parts[1];
    $mask = $prefix === 0 ? 0 : ((~((1 << (32 - $prefix)) - 1)) & 0xFFFFFFFF);
    return [ip2long($parts[0]) & $mask, $mask];
  }

  /**
   * @param string $column unsigned int IP column
   * @param int[] $cidr [network, mask] as returned by parseCidr()
   * @param string $prefix unique prefix for the bound parameter names
   * @return \yii\db\Expression
   */
  protected static function cidrExpression($column, $cidr, $prefix)
  {
    return new \yii\db\Expression("({$column} & :{$prefix}_mask) = :{$prefix}_network", [
      ":{$prefix}_mask" => $cidr[1],
      ":{$prefix}_network" => $cidr[0],
    ]);
  }
}
