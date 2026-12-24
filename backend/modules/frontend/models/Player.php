<?php

namespace app\modules\frontend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use app\modules\activity\models\PlayerQuestion;
use app\modules\activity\models\PlayerTreasure;
use app\modules\activity\models\SpinQueue;
use app\modules\activity\models\SpinHistory;
use app\modules\activity\models\Report;
use app\modules\activity\models\Stream;
use app\modules\gameplay\models\Hint;
use app\modules\gameplay\models\Finding;
use app\modules\gameplay\models\Treasure;
use yii\helpers\html;

/**
 * This is the model class for table "player".
 *
 * @property string $authKey
 *
 * @method ban()
 * @method saveWithSsl()
 * @method mail()
 * @method genPassword()
 * @method createTeam()
 *
 */
class Player extends PlayerAR
{
  const NEW_PLAYER = 'new-player';
  private $_skip_bandwidth;

  public function init()
  {
    parent::init();
    $this->on(self::NEW_PLAYER, ['\app\components\PlayerEvents', 'addToRank']);
    $this->on(self::NEW_PLAYER, ['\app\components\PlayerEvents', 'giveInitialHint']);
    $this->on(self::NEW_PLAYER, ['\app\components\PlayerEvents', 'sendInitialNotification']);
    $this->on(self::NEW_PLAYER, ['\app\components\PlayerEvents', 'addStream']);
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return array_merge(parent::rules(), [
      [['skip_bandwidth'], 'boolean'],
    ]);
  }

  /**
   * Whether the bandwidth of the player is not recorded.
   * @return bool
   */
  public function getSkip_bandwidth()
  {
    if ($this->_skip_bandwidth === null) {
      $this->_skip_bandwidth = $this->id !== null && PlayerBandwidthExclusion::find()->where(['player_id' => $this->id])->exists();
    }
    return $this->_skip_bandwidth;
  }

  public function setSkip_bandwidth($value)
  {
    $this->_skip_bandwidth = (bool) $value;
  }

  /**
   * {@inheritdoc}
   */
  public function afterSave($insert, $changedAttributes)
  {
    parent::afterSave($insert, $changedAttributes);
    if (array_key_exists('status', $changedAttributes) && (int) $this->status === self::STATUS_DELETED) {
      Grouping::deleteOwned($this->id);
    }
    if ($this->_skip_bandwidth === null) {
      return;
    }
    if ($this->_skip_bandwidth) {
      if (!PlayerBandwidthExclusion::find()->where(['player_id' => $this->id])->exists()) {
        (new PlayerBandwidthExclusion(['player_id' => $this->id]))->save(false);
      }
    } else {
      PlayerBandwidthExclusion::deleteAll(['player_id' => $this->id]);
    }
  }

  /**
   * Cancels the Stripe subscription of the player, if any, at the end of the paid period
   * @throws \Throwable when it could not be canceled
   */
  public function endSubscription()
  {
    if ($this->subscription !== null) {
      $this->subscription->cancelAtPeriodEnd();
    }
  }

  /**
   * {@inheritdoc}
   * The Stripe subscription ends when the status changes to one that cannot use
   * the platform. An email change (unverified) keeps it.
   */
  public function beforeSave($insert)
  {
    if (!$insert && $this->isAttributeChanged('status', false) && in_array((int) $this->status, [self::STATUS_DELETED, self::STATUS_SUSPENDED, self::STATUS_INACTIVE], true)) {
      try {
        $this->endSubscription();
      } catch (\Throwable $e) {
        Yii::error($e);
        $this->addError('status', Yii::t('app', 'Failed to cancel the Stripe subscription of the player: {message}', ['message' => $e->getMessage()]));
        return false;
      }
    }
    return parent::beforeSave($insert);
  }

  /**
   * {@inheritdoc}
   * A player whose Stripe subscription could not be canceled is not deleted.
   */
  public function beforeDelete()
  {
    try {
      $this->endSubscription();
    } catch (\Throwable $e) {
      Yii::error($e);
      return false;
    }
    return parent::beforeDelete();
  }

  /**
   * {@inheritdoc}
   */
  public function afterDelete()
  {
    parent::afterDelete();
    Grouping::deleteOwned($this->id);
  }

  /**
   * The bandwidth exclusion row of the player, when the bandwidth is not recorded.
   * @return \yii\db\ActiveQuery
   */
  public function getBandwidthExclusion()
  {
    return $this->hasOne(PlayerBandwidthExclusion::class, ['player_id' => 'id']);
  }

  public function ban()
  {
    $ban = new \app\modules\frontend\models\BannedPlayer;
    $ban->old_id = $this->id;
    $ban->username = $this->username;
    $ban->email = $this->email;
    $ban->registered_at = $this->created;
    $ban->banned_at = new \yii\db\Expression('NOW()');
    if ($ban->save()) {
      if ($this->delete() !== false)
        return true;
      $ban->delete();
    }
    return false;
  }
  /**
   * {@inheritdoc}
   */
  public function getAuthKey()
  {
    return $this->auth_key;
  }

  public function saveWithSsl()
  {
    if (!$this->save()) {
      Yii::error($this->getErrorSummary(true));
      return false;
    }

    if ($this->active == 1 && $this->status == self::STATUS_ACTIVE && $this->playerSsl === null) {
      $playerSsl = new PlayerSsl();
      $playerSsl->player_id = $this->id;
      $playerSsl->generate();
      if ($playerSsl->save()) {
        return $playerSsl->refresh();
      }
      Yii::error($playerSsl->getErrorSummary(true));
      return false;
    }
    return true;
  }

  public function saveNewPlayer()
  {
    if (!$this->saveWithSsl())
      return false;

    if (($profile = $this->profile) === null) {
      $profile = new Profile();
      $profile->player_id = $this->id;
    }

    $visibility = \Yii::$app->sys->profile_visibility;
    $profile->visibility = ($visibility === false || $visibility === null) ? 'ingame' : $visibility;
    $profile->gdpr = true;
    $profile->terms_and_conditions = true;
    if (!$profile->save()) {
      Yii::error($profile->getErrorSummary(true));
      return false;
    }
    return $profile;
  }

  /**
   * Steps that follow the creation of a new player, same as the frontend signup.
   * Activated players fire NEW_PLAYER, pending players get an email verification token.
   */
  public function completeRegistration()
  {
    if ($this->active == 1 && $this->status == self::STATUS_ACTIVE) {
      $this->trigger(self::NEW_PLAYER);
      return true;
    }
    if (!$this->active || $this->status == self::STATUS_INACTIVE) {
      return $this->generateEmailVerificationToken();
    }
    return true;
  }

  /**
   * Send mail to player with
   * @param string $subject
   * @param string $html
   * @param string $txt
   * @param array $headers
   * @return bool
   */
  public function mail($subject, $html, $txt, $headers = [])
  {
    // Get mailer
    try {
      $message = \Yii::$app->mailer->compose()
        ->setFrom([\app\modules\settings\models\Sysconfig::findOne('mail_from')->val => \app\modules\settings\models\Sysconfig::findOne('mail_fromName')->val])
        ->setTo([$this->email => $this->username])
        ->setSubject($subject)
        ->setTextBody($txt)
        ->setHtmlBody($html);
      foreach ($headers as $entry)
        $message->addHeader($entry[0], $entry[1]);
      $message->send();
      if (Yii::$app instanceof \yii\web\Application)
        \Yii::$app->session->addFlash('success', Yii::t('app', "The user {username} with email {email} has been mailed.", ['username' => $this->username, 'email' => $this->email]));
      else {
        echo Yii::t('app', "The user has been mailed."), "\n";
      }
    } catch (\Throwable $e) {
      if (Yii::$app instanceof \yii\web\Application)
        \Yii::$app->session->addFlash('notice', Yii::t('app', "Failed to send mail to user {username} with email {email}. {exception}", ['username' => $this->username, 'email' => $this->email, 'exception' => Html::encode($e->getMessage())]));
      else
        echo Yii::t('app', "Failed to send mail to user."), "\n";

      return false;
    }
    return true;
  }

  public function genPassword($password)
  {
    if ($password === false or $password === '0') {
      $password = Yii::$app->security->generateRandomString(8);
      echo Yii::t('app', "Autogenerated password: {password}\n", ['password' => $password]);
    }
    return $password;
  }

  public function createTeam($team_name, $approved)
  {
    if ($team_name === false)
      return;

    $team = Team::findOne(['name' => trim($team_name)]);
    if ($team === null) {
      $team = new Team();
      $team->name = trim($team_name);
      $team->academic = $this->academic;
      $team->token = Yii::$app->security->generateRandomString(20);
      $team->owner_id = $this->id;
      $team->description = $this->username;
      $team->save(false);
      $ts = new \app\modules\activity\models\TeamScore();
      $ts->team_id = $team->id;
      $ts->points = 0;
      $ts->save();
    }
    if (($tp = TeamPlayer::findOne(['team_id' => $team->id, 'player_id' => $this->id])) === null) {
      $tp = new TeamPlayer;
      $tp->player_id = $this->id;
      $tp->team_id = $team->id;
    }

    $tp->approved = intval($approved);
    if ($team->owner_id === $this->id) {
      $tp->approved = 1;
    }

    if (!$tp->save())
      echo Yii::t('app', "Error saving team player\n");
    $ti = new \app\modules\frontend\models\TeamInvite(['team_id' => $team->id, 'token' => Yii::$app->security->generateRandomString(8)]);
    if (!$ti->save()) {
      echo Yii::t('app', "Error saving team invite\n");
      Yii::error($ti->getErrorSummary(true));
    }
  }

  /**
   * Send a notification to current user
   */
  public function notify($type = "info", $title, $body, $cc = true, $archive = true, $apiOnly = false)
  {
    try {
      $publisher = new \app\services\ServerPublisher(Yii::$app->params['serverPublisher']);
      if ($apiOnly !== false)
        $publisher->publish($this->id, 'apiNotifications', []);
      else
        $publisher->publish($this->id, 'notification', ['type' => $type, 'title' => $title, 'body' => $body]);
    } catch (\Throwable $e) {
      // on publishing error make sure we store the notification as pending
      $cc = true;
      $archive = false;
      Yii::error($e->getMessage());
    }

    if($this->online!=1) $archive = false;

    if ($cc === true) {
      $n = new \app\modules\activity\models\Notification;
      $n->player_id = $this->id;
      $n->archived = $archive;
      $n->category = $type;
      $n->title = $title;
      $n->body = $body;
      return $n->save();
    }
    return true;
  }

  public function getAcademicLong()
  {
    return Yii::$app->sys->{"academic_" . $this->academic . "long"};
  }

  public function getAcademicShort()
  {
    return Yii::$app->sys->{"academic_" . $this->academic . "short"};
  }
  public function getVerification_token()
  {
    if (($model = PlayerToken::findOne(['player_id' => $this->id, 'type' => 'email_verification'])) !== null)
      return $model->token;
    return null;
  }

  public function getPassword_reset_token()
  {
    if (($model = PlayerToken::findOne(['player_id' => $this->id, 'type' => 'password_reset'])) !== null)
      return $model->token;
    return null;
  }
  /**
   * Generates new password reset token
   */
  public function generatePasswordResetToken()
  {
    if (($model = PlayerToken::findOne(['player_id' => $this->id, 'type' => 'password_reset'])) === null) {
      $model = new PlayerToken();
      $validity = (\Yii::$app->sys->password_reset_token_validity === false) ? '10 day' : \Yii::$app->sys->password_reset_token_validity;
      $model->player_id = $this->id;
      $model->type = 'password_reset';
      $model->expires_at = \Yii::$app->formatter->asDatetime(new \DateTime('NOW + ' . $validity), 'php:Y-m-d H:i:s');
      $model->token = str_replace('_', '-', Yii::$app->security->generateRandomString(30));
      $model->save();
    }
  }

  public function generateEmailVerificationToken()
  {
    if (($model = PlayerToken::findOne(['player_id' => $this->id, 'type' => 'email_verification'])) === null) {
      $model = new PlayerToken();
      $validity = (\Yii::$app->sys->mail_verification_token_validity === false) ? '10 day' : \Yii::$app->sys->mail_verification_token_validity;
      $model->player_id = $this->id;
      $model->type = 'email_verification';
      $model->expires_at = \Yii::$app->formatter->asDatetime(new \DateTime('NOW + ' . $validity), 'php:Y-m-d H:i:s');
      $model->token = str_replace('_', '-', Yii::$app->security->generateRandomString(30));
      return $model->save();
    }
    return true;
  }
}
