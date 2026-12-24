<?php

/**
 * @author Pantelis Roditis <proditis@echothrust.com>
 * @copyright 2019
 * @since 0.1
 */

namespace app\commands;

use app\modules\activity\models\PlayerVpnHistory;
use Yii;
use yii\console\Exception as ConsoleException;
use yii\helpers\Console;
use yii\console\Controller;
use app\modules\settings\models\Sysconfig;
use app\modules\frontend\models\Player;
use app\modules\frontend\models\Profile;
use app\modules\frontend\models\Team;
use app\modules\frontend\models\TeamPlayer;
use app\modules\frontend\models\PlayerSsl;
use app\modules\frontend\models\PlayerSuspend;
use app\modules\frontend\models\PlayerInactivityNotice;
use yii\console\ExitCode;
use yii\helpers\ArrayHelper;
use yii\console\widgets\Table;

/**
 * Manages users.
 *
 * @author proditis
 */
class PlayerController extends Controller
{
  /**
   * @var bool when set, `player/suspend-inactive` sends no mail (no warning, no suspension mail) and does not warn
   */
  public $silent = false;

  public function options($actionID)
  {
    $options = parent::options($actionID);
    if ($actionID === 'suspend-inactive') {
      $options[] = 'silent';
    }
    return $options;
  }

  /**
   * Player list.
   * @param string $filter filter: all, enabled, disabled.
   */
  public function actionIndex($filter = 'all')
  {
    $filters = ['all', 'active', 'inactive'];
    if (!in_array($filter, $filters)) {
      throw new ConsoleException(Yii::t('app', 'Filter accepts values: {values}', ['values' => implode(',', $filters)]));
    }

    $players = Player::find();
    switch ($filter) {
      case 'active':
        $players->where(['active' => 1]);
        break;

      case 'inactive':
        $players->where(['active' => 0]);
        break;
    }

    $this->playerList($players->all());
  }

  /**
   * Regenerate player activkeys
   */
  public function actionGenerateActivKeys($filter = 'all')
  {
    $filters = ['all', 'active', 'inactive'];
    if (!in_array($filter, $filters)) {
      throw new ConsoleException(Yii::t('app', 'Filter accepts values: {values}', ['values' => implode(',', $filters)]));
    }

    $players = Player::find();
    switch ($filter) {
      case 'active':
        $players->where(['active' => 1]);
        break;

      case 'inactive':
        $players->where(['active' => 0]);
        break;
    }

    foreach ($players->all() as $player) {
      $player->activkey = substr(hash('sha512', Yii::$app->security->generateRandomString(64)), 0, 32);;
      if (!$player->save()) {
        throw new ConsoleException('Failed to save player:' . $player->username . '. ' . implode(', ', $player->getErrors()));
      }
    }
  }

  /**
   * Regenerate player auth keys
   */
  public function actionGenerateAuthKeys($filter = 'all')
  {
    $filters = ['all', 'active', 'inactive'];
    if (!in_array($filter, $filters)) {
      throw new ConsoleException(Yii::t('app', 'Filter accepts values: {values}', ['values' => implode(',', $filters)]));
    }

    $players = Player::find();
    switch ($filter) {
      case 'active':
        $players->where(['active' => 1]);
        break;

      case 'inactive':
        $players->where(['active' => 0]);
        break;
    }

    foreach ($players->all() as $player) {
      $player->auth_key = Yii::$app->security->generateRandomString();
      if (!$player->save()) {
        throw new ConsoleException('Failed to save player:' . $player->username . '. ' . implode(', ', $player->getErrors()));
      }
    }
  }

  /**
   * @param Player[] $players
   */
  protected function playerList(array $players)
  {
    if (empty($players)) {
      $this->p('No players found.');
      return;
    }

    $this->stdout(sprintf("%4s %-32s %-24s %-16s %-8s\n", 'ID', 'Email address', 'User name', 'Created', 'Status'), Console::BOLD);
    $this->stdout(str_repeat('-', 94) . PHP_EOL);

    foreach ($players as $player) {
      printf(
        "%4d %-32s %-24s %-16s %-8s\n",
        $player->id,
        $player->email,
        $player->username,
        $player->created,
        $player->active == 1 ? 'ACTIVE' : 'INACTIVE'
      );
    }
  }

  /*
    Mail Users their activation URL
  */
  public function actionMail($active = false, $email = false, $status = 9, $approval = 1, $sleep = 0, $limit = 0)
  {
    // Get innactive players
    if ($email !== false && $email != '0') {
      $players = Player::find()->where(['active' => $active, 'status' => $status, 'email' => trim(str_replace(array("\xc2\xa0", "\r\n", "\r"), "", $email))])->all();
      $this->stdout("Mailing user: " . trim(str_replace(array("\xc2\xa0", "\r\n", "\r"), "", $email)) . "\n", Console::BOLD);
    } else {
      $q = Player::find()->where(['active' => $active, 'status' => $status, 'approval' => $approval]);
      if (intval($limit) !== 0)
        $q->limit($limit);
      $players = $q->all();
      $this->stdout("Mailing Registered users:\n", Console::BOLD);
    }
    $event_name = Sysconfig::findOne('event_name')->val;
    $emailtpl = \app\modules\content\models\EmailTemplate::findOne(['name' => 'emailVerify']);
    $subject = Yii::t('app', '{event_name} Account approved', ['event_name' => trim(Yii::$app->sys->event_name)]);

    foreach ($players as $player) {
      // Generate activation URL
      $activationURL = sprintf("https://%s/verify-email?token=%s", \Yii::$app->sys->offense_domain, $player->verification_token);
      $contentHtml = \app\components\BaseController::renderPhpContent("?>" . $emailtpl->html, ['user' => $player, 'verifyLink' => $activationURL]);
      $contentTxt = \app\components\BaseController::renderPhpContent("?>" . $emailtpl->txt, ['user' => $player, 'verifyLink' => $activationURL]);

      $this->stdout($player->email);
      if ($player->mail($subject, $contentHtml, $contentTxt) === true) {
        if (\Yii::$app->sys->require_approval && $player->approval != 2) {
          $player->approval = 2;
          $player->save();
        }
        $this->stdout(" Ok\n");
      } else {
        $this->stdout(" Not Ok\n");
      }
      if (intval($sleep) > 0)
        usleep($sleep);
    }
  }

  /*
    Register Users and generate OpenVPN keys and settings
  */
  public function actionRegister($username, $email, $fullname, $password = false, $player_type = "offense", bool $active = true, int $status = 9, $academic = false, $team_name = false, $approved = 0)
  {
    echo "Registering: ", $email, "\n";
    $trans = Yii::$app->db->beginTransaction();
    try {
      $player = new Player;
      $player->academic = intval($academic);
      if ($username === '') {
        $unique = false;
        while ($unique !== null) {
          $username = \app\components\Produce::dockernames();
          $unique = Player::findOne(['username' => $username]);
        }
        $player->username = $username;
        echo 'Autogenerated username: ', $player->username, "\n";
      } else
        $player->username = trim(str_replace(array("\xc2\xa0", "\r\n", "\r"), "", $username));

      $player->email = trim(str_replace(array("\xc2\xa0", "\r\n", "\r"), "", $email));
      $player->fullname = trim(str_replace(array("\xc2\xa0", "\r\n", "\r"), "", $fullname));
      $player->type = $player_type;
      if ($password === "" || $password === false)
        $password = $player->genPassword(false);

      $player->password = Yii::$app->security->generatePasswordHash($password);

      $player->active = intval($active);
      $player->status = $status;

      $player->auth_key = Yii::$app->security->generateRandomString();

      if (!$player->saveNewPlayer()) {
        throw new ConsoleException('Failed to save player:' . $player->username . "\n");
      }

      if (!$player->completeRegistration()) {
        throw new ConsoleException('Failed to complete registration for player:' . $player->username . "\n");
      }

      $player->createTeam($team_name, $approved);
      $trans->commit();
    } catch (\Throwable $e) {
      print $e->getMessage();
      $trans->rollback();
    }
  }

  /**
   * Regenerate SSL certificates for players
   */
  public function actionRegenerateCerts($player_id = null)
  {
    if (intval($player_id) === 0)
      $players = Player::find()->where(['active' => 1, 'status' => 10])->all();
    else
      $players = Player::find()->where(['id' => intval($player_id)])->all();

    foreach ($players as $player) {
      $player->playerSsl->generate();
      $player->playerSsl->save();
      sleep(1);
    }
  }

  /**
   * Change password for a userid or email
   */
  public function actionPassword($emailORid, $password)
  {
    $p = Player::find();
    if (intval($emailORid) === -1)
      return Player::updateAll(['password' => Yii::$app->security->generatePasswordHash($password)]) === false;
    if ($emailORid === 'all')
      $players = $p->all();
    else
      $players = $p->where(['id' => $emailORid])->orWhere(['email' => $emailORid])->all();
    $trans = Yii::$app->db->beginTransaction();
    try {
      foreach ($players as $player) {
        $player->password = Yii::$app->security->generatePasswordHash($password);
        if (!$player->update(true, ['password']))
          $this->p("Failed to change password for [{player}]", ['player' => $player->username]);
        else
          $this->p("Password for [{player}] changed", ['player' => $player->username]);
      }
      $trans->commit();
    } catch (\Throwable $e) {
      print $e->getMessage();
      $trans->rollback();
    }
  }

  /**
   * List number of pending avatars.
   * @param boolean $full full listing of pending avatar profile ids and profile owner
   */
  public function actionPendingAvatars($full = false)
  {
    $pendingProfiles = Profile::find()->where(['approved_avatar' => false]);
    if ($full !== false) {
      foreach ($pendingProfiles->all() as $p) {
        echo $p->id, " ", $p->owner->username, "\n";
      }
    } else if ($pendingProfiles->count() > 0)
      echo $pendingProfiles->count(), " pending profile avatar", $pendingProfiles->count() > 1 ? 's' : '', "\n";
  }

  /**
   * Check mails for known spammers.
   */
  public function actionCheckStopforumspam($interval = null, $confidence = 90)
  {
    $players = Player::find();
    if ($interval !== null) {
      $exp = new \yii\db\Expression('created >= NOW() - INTERVAL ' . $interval);
      $players->where($exp);
    }
    foreach ($players->all() as $p) {
      $SFS = new \app\components\StopForumSpam();
      //echo "Processing ",$p->email,"\n";
      $SFS->email = $p->email;
      $result = $SFS->check();
      $retData = json_decode($result)->email;
      if (property_exists($retData, 'confidence') && $retData->confidence >= intval($confidence)) {
        printf("Banning %d: %s %d %d => %s\n", $p->id, $p->email, $p->active, $p->status, floatval($retData->confidence));
        $p->ban();
      }
    }
  }

  /**
   * Check mails for known spam and disposable hosters.
   */
  public function actionCheckSpammy($domains = false)
  {
    $skip_domains = $DNS_NS = $DNS_MX = $DNS_A = [];
    $players = Player::find()->select(["SUBSTRING_INDEX(email,'@',-1) as email"])->distinct();
    foreach ($skip_domains as $d)
      $players->andWhere(['not like', 'email', $d]);
    echo "Found ", $players->count(), " distinct domains.\n";
    foreach ($players->all() as $p) {
      try {
        $DNS_NS = dns_get_record($p->email, DNS_NS);
        $DNS_MX = dns_get_record($p->email, DNS_MX);
        $DNS_A = dns_get_record($p->email, DNS_A);
      } catch (\Throwable $e) {
        echo "Error: Failed to resolve [", $p->email, "]", $e->getMessage(), "\n";
      }
      if ($DNS_NS === [] && $DNS_MX === []) {
        echo "Domain[", $p->email, "] has empty MX & NS records\n";
      }
      $validator = new \app\components\validators\MXServersValidator();
      $validator->mxonly = true;
      if (!$validator->validate($p->email, $error)) {
        echo "Domain[", $p->email, "] MX Validator error\n";
      }
    }
  }

  /**
   * Check users with duplicate IP
   */
  public function actionCheckDupips($skip_uids = false)
  {
    $table = "player_ips_" . substr(md5(Yii::$app->security->generateRandomString(32)), 0, 12);
    echo "Using table $table\n";
    $populate_ips[] = "create table $table (id integer unsigned not null, ip integer unsigned not null, primary key (id,ip)) engine=memory";
    $populate_ips[] = "INSERT IGNORE INTO $table SELECT id,signup_ip FROM player_last WHERE signup_ip IS NOT null";
    $populate_ips[] = "INSERT IGNORE INTO $table SELECT id,signin_ip FROM player_last WHERE signin_ip IS NOT null";
    $populate_ips[] = "INSERT IGNORE INTO $table SELECT player_id as id,vpn_remote_address FROM player_vpn_history WHERE 1=1";
    foreach ($populate_ips as $query) {
      if (substr($query, 0, 6) == "INSERT" && $skip_uids !== false)
        $query .= " AND id not in ($skip_uids)";
      Yii::$app->db->createCommand($query)->execute();
    }
    $offenders = Yii::$app->db->createCommand("select inet_ntoa(ip) as IP,group_concat(id) as players from $table group by ip having count(id)>1")->queryAll();
    Yii::$app->db->createCommand("DROP TABLE $table")->execute();
    foreach ($offenders as $offense) {
      $players = ArrayHelper::getColumn(Player::find()->where("id in (" . $offense['players'] . ")")->all(), 'username');
      printf("%s => %s\n", $offense['IP'], implode(',', $players));
    }
  }

  public function actionFailValidation($delete = false, $extended = false, $csv = false)
  {
    $allRecords = Player::find()->where(['status' => 10])->all();
    foreach ($allRecords as $p) {
      if ($extended !== false)
        $p->scenario = 'extendedValidator';
      else
        $p->scenario = 'validator';
      if (!$p->validate()) {
        echo boolval($csv) === true ? $p->id . "," . $p->username : Table::widget([
          'headers' => ['ID: ' . $p->id . ' ' . $p->username, 'Description'],
          'rows' => $this->getErrorRows($p),
        ]);
        if (boolval($delete) !== false && $p->delete()) {
          echo boolval($csv) === true ? ",deleted" : $p->id . " Deleted\n";
        }
        echo boolval($csv) === true ? "\n" : "";
      }
    }
  }

  public function actionFailValidationProfiles($fix = false)
  {
    $allRecords = Profile::find()->all();
    $fields = ['twitter', 'youtube', 'htb', 'discord', 'github'];
    foreach ($allRecords as $p) {
      $p->scenario = 'validator';
      if (!$p->validate()) {
        echo Table::widget([
          'headers' => ['Error for ID: ' . $p->id, 'Description'],
          'rows' => $this->getErrorRows($p),
        ]);
        if ($fix !== false) {
          foreach ($p->getErrors() as $attribute => $errors) {
            if ($attribute === 'twitter' && $p->twitter[0] === '@') {
              $p->twitter = str_replace('@', '', $p->twitter);
            } elseif (array_search($attribute, $fields) !== false) {
              $p->$attribute = null;
            } else
              printf("Failing attribute not on the list %s", $attribute);
          }
          $p->save();
          echo $p->id, " fixed\n";
        }
      }
    }
  }

  /**
   * Penalize a player that is using a writeup hoarder and disable access to the hoarder. The user is penalized with a 1/3 reduction of points and headshot timers zeroed out.
   * @param integer $hoarder_id the ID of the writeup hoarder
   * @param integer $beneficiary_id the ID of the beneficiary
   */
  public function actionPenalizeWithHoarder($hoarder_id, $beneficiary_id)
  {
    Yii::$app->db->createCommand("update ignore player_target_help set player_id=:beneficiary_id where player_id=:hoarder_id", [':beneficiary_id' => $beneficiary_id, ':hoarder_id' => $hoarder_id])->execute();
    if (($hoarder = Player::findOne($hoarder_id)) !== null) {
      $hoarder->endSubscription();
      \app\modules\frontend\models\Grouping::deleteOwned($hoarder->id);
    }
    Yii::$app->db->createCommand("update player SET status=0, active=0 WHERE id=:player_id", [':player_id' => $hoarder_id])->execute();
    Yii::$app->db->createCommand("update headshot set timer=0 WHERE player_id=:player_id", [':player_id' => $beneficiary_id])->execute();
    Yii::$app->db->createCommand("SET @TRIGGER_CHECKS=FALSE")->execute();
    Yii::$app->db->createCommand("update stream set points=round(points/3) WHERE player_id=:player_id AND points>0", [':player_id' => $beneficiary_id])->execute();
    Yii::$app->db->createCommand("update player_score set points=(SELECT sum(points) from stream where player_id=:player_id) WHERE player_id=:player_id", [':player_id' => $beneficiary_id])->execute();
    Yii::$app->db->createCommand("SET @TRIGGER_CHECKS=TRUE")->execute();
  }

  public function p($message, array $params = [])
  {
    $this->stdout(Yii::t('app', $message, $params) . PHP_EOL);
  }

  private function getErrorRows($model)
  {
    $errors = $model->getErrors();
    $errorows = null;
    foreach ($errors as $field => $errstrs) {
      $errorows[] = [$model->{$field}, implode(" ", $errstrs)];
    }
    return $errorows;
  }

  /**
   * Fetch identification files from frontend
   * @param string $filter Filter players by all, active and inactive
   * @param string $scheme Default scheme to use
   * @param string $strict Strict cURL SSL checking
   */
  public function actionFetchIdentification($filter = 'inactive', $scheme = 'https', $strict = true)
  {
    $opts = array(
      "ssl" => array(
        "verify_peer" => $strict,
        "verify_peer_name" => $strict,
      ),
    );

    $filters = ['all', 'active', 'inactive'];
    if (!in_array($filter, $filters)) {
      throw new ConsoleException(Yii::t('app', 'Filter accepts values: {values}', ['values' => implode(',', $filters)]));
    }

    $players = Player::find();
    switch ($filter) {
      case 'active':
        $players->where(['status' => 10]);
        break;

      case 'inactive':
        $players->where(['status' => 9]);
        break;
    }
    foreach ($players->all() as $player) {
      $baseDir = \Yii::getAlias('@app/web/identificationFiles/');
      echo "processing ", $player->username;
      if (!$player->metadata) {
        echo " no metadata\n";
        continue;
      }

      if (file_exists($baseDir . $player->metadata->identificationFile)) {
        echo " found local file\n";
      } else {
        $ch = curl_init("$scheme://" . Yii::$app->sys->offense_domain . '/identificationFiles/' . $player->metadata->identificationFile);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $strict);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $strict);

        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        try {
          if ($status == 200) {
            echo " => grabbing ", $baseDir . $player->metadata->identificationFile, "\n";
            file_put_contents($baseDir . $player->metadata->identificationFile, fopen("$scheme://" . Yii::$app->sys->offense_domain . '/identificationFiles/' . $player->metadata->identificationFile, 'rb', false, stream_context_create($opts)));
          } else {
            echo ", remote identification file not found\n";
          }
        } catch (\Throwable $e) {
          var_dump($e);
        }
      }
    }
  }

  /**
   * Send a notification to ap layer through WS server
   * @param string $id Send to player by ID (0 means all)
   * @param string $type The type of notification(s)
   * @param string $title The title of notification(s)
   * @param string $body The body of notification(s)
   */
  public function actionWsNotify($id = 0, $type = "swal:info", $title = "Title", $body = "Body")
  {
    $players = Player::find();
    if ($id > 0)
      $players->where(['player.id' => $id]);

    foreach ($players->all() as $p) {
      $p->notify($type, $title, $body);
    }
  }

  /**
   * Warns and suspends the players that have no activity.
   *
   * Does nothing unless the sysconfig key `player_inactive_suspend` is set and
   * `player_inactive_suspend_after` has a value (eg `10 DAY`, `1 YEAR`). The last
   * activity of a player is the newest of the last visit on the pUI, the last VPN
   * connection, the last stream message and the last update of the profile, or the
   * creation of the player when there is none. A player whose last activity is older than
   * `player_inactive_suspend_after` is suspended (the `inactivity` type of
   * player_suspend), a player that will get there in `player_inactive_suspend_warn_before`
   * is warned by mail once. A warning is removed when the player shows activity after it.
   * Only active players (status 10) that are not admins are checked.
   * With `--silent` no mail is sent, there is no warning step and the overdue players are only suspended.
   */
  public function actionSuspendInactive()
  {
    if (Yii::$app->sys->player_inactive_suspend !== true) {
      return ExitCode::OK;
    }
    $after = trim((string) Yii::$app->sys->player_inactive_suspend_after);
    $warn = trim((string) Yii::$app->sys->player_inactive_suspend_warn_before);
    if ($after === '') {
      return ExitCode::OK;
    }
    foreach (['player_inactive_suspend_after' => $after, 'player_inactive_suspend_warn_before' => $warn] as $key => $value) {
      if ($value !== '' && !preg_match('/^\d+\s(YEAR|MONTH|DAY|HOUR|MINUTE|SECOND)$/i', $value)) {
        throw new ConsoleException(Yii::t('app', 'The value of {key} must be a number followed by one of: YEAR, MONTH, DAY, HOUR, MINUTE, SECOND.', ['key' => $key]));
      }
    }

    $floor = 'IFNULL(p.created, p.ts)';
    $lastActive = "GREATEST($floor, IFNULL(pl.on_pui, $floor), IFNULL(pl.on_vpn, $floor), IFNULL(pr.updated_at, $floor), IFNULL((SELECT MAX(s.ts) FROM stream s WHERE s.player_id = p.id), $floor))";
    $from = 'FROM player p LEFT JOIN player_last pl ON pl.id = p.id LEFT JOIN profile pr ON pr.player_id = p.id LEFT JOIN player_inactivity_notice n ON n.player_id = p.id';
    $db = Yii::$app->db;

    // warnings of players that became active again or are no longer active
    $db->createCommand("DELETE n FROM player_inactivity_notice n JOIN player p ON p.id = n.player_id LEFT JOIN player_last pl ON pl.id = p.id LEFT JOIN profile pr ON pr.player_id = p.id WHERE p.status != 10 OR $lastActive > n.warned_at")->execute();

    // suspend
    $rows = $db->createCommand("SELECT p.id, $lastActive AS last_active, UNIX_TIMESTAMP($lastActive) AS last_active_ts $from WHERE p.status = 10 AND p.active = 1 AND $lastActive + INTERVAL $after <= NOW()")->queryAll();
    foreach ($rows as $row) {
      $player = Player::findOne($row['id']);
      if ($player === null || $this->isAdminPlayer($player->id)) {
        continue;
      }
      $suspend = new PlayerSuspend([
        'player_id' => $player->id,
        'type' => PlayerSuspend::TYPE_INACTIVITY,
        'message' => Yii::t('app', 'Your account was suspended because it had no activity for a long time. Last activity was at {last} UTC.', ['last' => gmdate('Y-m-d H:i', (int) $row['last_active_ts'])]),
        'reason' => Yii::t('app', 'Suspended by the inactivity check, no activity since {last}.', ['last' => $row['last_active']]),
      ]);
      if (!$suspend->suspend()) {
        $this->stdout("Failed to suspend {$player->username}: " . implode(' ', $suspend->getErrorSummary(true)) . "\n");
        continue;
      }
      PlayerInactivityNotice::deleteAll(['player_id' => $player->id]);
      $this->stdout("Suspended {$player->username}, no activity since {$row['last_active']}\n");
      if (!$this->silent) $this->mailInactivity($player, 'inactivitySuspended', ['player' => $player->username, 'lastActive' => $row['last_active']]);
    }

    // warn
    if ($warn === '' || $this->silent) {
      return ExitCode::OK;
    }
    $rows = $db->createCommand("SELECT p.id, $lastActive AS last_active, $lastActive + INTERVAL $after AS suspend_at, NOW() AS now $from WHERE p.status = 10 AND p.active = 1 AND n.player_id IS NULL AND $lastActive + INTERVAL $after - INTERVAL $warn <= NOW()")->queryAll();
    foreach ($rows as $row) {
      $player = Player::findOne($row['id']);
      if ($player === null || $this->isAdminPlayer($player->id)) {
        continue;
      }
      $days = max(0, (int) ceil((strtotime($row['suspend_at']) - strtotime($row['now'])) / 86400));
      if (!$this->mailInactivity($player, 'inactivityWarning', ['player' => $player->username, 'lastActive' => $row['last_active'], 'suspendAt' => $row['suspend_at'], 'days' => $days])) {
        continue;
      }
      $notice = new PlayerInactivityNotice(['player_id' => $player->id, 'warned_at' => $row['now']]);
      $notice->save();
      $this->stdout("Warned {$player->username}, suspension on {$row['suspend_at']}\n");
    }

    return ExitCode::OK;
  }

  /**
   * Sends an email template to a player, the title of the template is the subject.
   * @param Player $player the receiver
   * @param string $name the name of the email template
   * @param array $params the variables of the template
   * @return bool whether the email was sent
   */
  protected function mailInactivity($player, $name, $params)
  {
    $tpl = \app\modules\content\models\EmailTemplate::findOne(['name' => $name]);
    if ($tpl === null) {
      Yii::error("Missing email template $name");
      return false;
    }
    $subject = trim(\app\components\BaseController::renderPhpContent('?>' . $tpl->title, $params));
    $html = \app\components\BaseController::renderPhpContent('?>' . $tpl->html, $params);
    $txt = \app\components\BaseController::renderPhpContent('?>' . $tpl->txt, $params);

    return $player->mail($subject, $html, $txt) === true;
  }

  /**
   * @param int $id player id
   * @return bool whether the player is an admin (`admin_ids` of the params, sysconfig `admin_ids` or `admin_player:ID`), the same as the frontend Player::getIsAdmin()
   */
  protected function isAdminPlayer($id)
  {
    if (in_array((int) $id, array_map('intval', Yii::$app->params['admin_ids'] ?? []), true)) {
      return true;
    }
    if (Yii::$app->sys->{'admin_player:' . $id}) {
      return true;
    }
    $ids = Yii::$app->sys->admin_ids;
    if (!$ids) {
      return false;
    }

    return in_array((int) $id, array_map('intval', explode(',', (string) $ids)), true);
  }
}
