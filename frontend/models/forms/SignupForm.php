<?php

namespace app\models\forms;

use Yii;
use yii\base\Model;
use app\models\Player;
use app\models\PlayerSsl;
use app\models\PlayerRelation;
use app\models\GroupingInvite;
use yii\behaviors\AttributeTypecastBehavior;

/**
 * Signup form
 */
class SignupForm extends Model
{
  public $username;
  public $email;
  public $password;
  public $terms_and_conditions;
  public $affiliation;
  public $identificationFile;
  public $identificationPath;
  public $fullname;
  public $gdpr;
  public $captcha;
  public $grouping = 0;

  /**
   * @var string|null country id taken from the Cloudflare headers by CloudflareCountryValidator
   */
  public $country;

  /**
   * @var bool true when the grouping filters matched a closed (full or ended) grouping and the player was put in grouping 0
   */
  public $groupingClosed = false;

  /**
   * @var string|null the message of the grouping limit that closed the grouping, null for the default message
   */
  public $groupingMessage;

  /**
   * @var int|null the grouping that the filters matched when its limit is full or has ended (the signup was refused or put in group 0), null otherwise
   */
  public $groupingFull;

  /**
   * @var string|null the type (CIDR, EMAIL, USERNAME) of the grouping filter that matched, INVITE for an invite link, null when the grouping is 0
   */
  public $groupingMatchedBy;

  /**
   * @var mixed the grouping the player confirmed to join
   */
  public $groupingConfirm;

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      //[['terms_and_conditions','gdpr'],'required'],
      [['terms_and_conditions', 'gdpr'], 'boolean'],
      [['terms_and_conditions', 'gdpr'], 'default', 'value' => true],
      [['gdpr'], 'in', 'range' => [true], 'message' => \Yii::t('app', 'You need to accept our Privacy Policy')],
      [['terms_and_conditions'], 'in', 'range' => [true], 'message' => \Yii::t('app', 'You need to accept our Terms and Conditions')],
      ['username', 'trim'],
      ['username', 'required'],
      ['username', 'unique', 'targetClass' => '\app\models\Player', 'message' => \Yii::t('app', 'This username has already been taken.')],
      ['username', '\app\components\validators\BannedUsernameValidator'],
      ['username', 'string', 'min' => intval(Yii::$app->sys->username_length_min), 'max' => intval(Yii::$app->sys->username_length_max)],
      [['username'], '\app\components\validators\LowerRangeValidator', 'not' => true, 'range' => \app\models\Player::RESERVED_USERNAMES],
      [['username'], 'match', 'not' => true, 'pattern' => '/[^a-zA-Z0-9]/', 'message' => \Yii::t('app', 'Invalid characters in username.')],

      ['email', 'trim'],
      ['email', 'required'],
      ['email', 'email', 'checkDNS' => true],
      ['email', 'string', 'min' => 6, 'max' => 255],
      ['email', 'unique', 'targetClass' => '\app\models\Player', 'message' => \Yii::t('app', 'This email address has already been taken.')],
      ['email', '\app\components\validators\BannedEmailValidator'],
      ['username', '\app\components\validators\HourRegistrationValidator',    'client_ip' => \Yii::$app->request->userIp, 'max' => Yii::$app->sys->signup_HourRegistrationValidator, 'when' => function ($model) {
        return Yii::$app->sys->signup_HourRegistrationValidator !== false;
      }],
      ['username', '\app\components\validators\TotalRegistrationsValidator',  'client_ip' => \Yii::$app->request->userIp, 'max' => Yii::$app->sys->signup_TotalRegistrationsValidator, 'when' => function ($model) {
        return Yii::$app->sys->signup_TotalRegistrationsValidator !== false;
      }],
      ['username', '\app\components\validators\GroupingFilterValidator', 'client_ip' => \Yii::$app->request->userIp, 'when' => function ($model) {
        return Yii::$app->sys->academic_grouping !== false && Yii::$app->sys->signup_GroupingFilterValidator !== false && $model->invite() === null;
      }],
      ['groupingConfirm', function ($attribute) {
        // a group confirmed on the page that is not the result any more is not a confirmation either
        if (($this->groupingNotice() || (int) $this->groupingConfirm !== 0) && (int) $this->groupingConfirm !== (int) $this->grouping) {
          $this->addError($attribute, \Yii::t('app', 'Please confirm the category you will join.'));
        }
      }, 'skipOnEmpty' => false],
      ['username', '\app\components\validators\CloudflareCountryValidator', 'when' => function ($model) {
        return Yii::$app->sys->signup_CloudflareCountryValidator !== false;
      }],
      ['email',    '\app\components\validators\VerifymailValidator',          'when' => function ($model) {
        return (bool)Yii::$app->sys->signup_ValidatemailValidator && \Yii::$app->sys->disable_mail_validation !== true;
      }, 'skipOnError' => false, 'skipOnEmpty' => false],
      ['email',    '\app\components\validators\StopForumSpamValidator',       'max' => Yii::$app->sys->signup_StopForumSpamValidator, 'when' => function ($model) {
        return Yii::$app->sys->signup_StopForumSpamValidator !== false && \Yii::$app->sys->disable_mail_validation !== true;
      }, 'skipOnError' => false, 'skipOnEmpty' => false],
      ['email',   '\app\components\validators\MXServersValidator',  'mxonly' => true,           'when' => function ($model) {
        return Yii::$app->sys->signup_MXServersValidator !== false && \Yii::$app->sys->disable_mail_validation !== true;
      }, 'skipOnError' => false, 'skipOnEmpty' => false],
      //['email', '\app\components\validators\WhoisValidator', ],

      ['captcha', 'captcha'],

      ['password', 'required'],
      ['password', 'string', 'min' => 8, 'max' => 255],

      ['affiliation', 'trim', 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
      ['affiliation', 'required', 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
      ['affiliation', 'string', 'max' => 255, 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
      ['identificationFile', 'required', 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
      [
        ['identificationFile'],
        'file',
        'skipOnEmpty' => true,
        'extensions' => 'pdf, jpg, png, jpeg, docx',
        'minSize' => 1024,
        'tooSmall' => 'File must be at least 1Kb in size...',
        'maxSize' => 50000000,
        'when' => function ($model) {
          return Yii::$app->sys->player_require_identification === true;
        }
      ],
      [['fullname'], 'required', 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
      [['fullname'], 'trim', 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
      [['fullname'], 'string', 'max' => 128, 'when' => function ($model) {
        return Yii::$app->sys->player_require_identification === true;
      }],
    ];
  }

  /**
   * @return bool whether the player is shown the grouping they match and has to confirm it
   */
  public function groupingNotice()
  {
    return $this->groupingMatchedBy === 'INVITE' || ($this->groupingMatchedBy !== null && Yii::$app->sys->signup_GroupingNotice !== false);
  }

  /**
   * @return int|null the grouping that the player matches but will not join, because it is full or its limit has ended
   */
  public function closedGrouping()
  {
    return $this->groupingClosed && $this->groupingFull > 0 ? (int) $this->groupingFull : null;
  }

  /**
   * Gets the group invite that the visitor is signing up with. The token is kept
   * in the session when a guest opens an invite link. With an invite, signup
   * skips the grouping filters, places the player in the group of the invite and
   * records the use of the invite.
   *
   * @return GroupingInvite|null null when there is no token, the invite is single
   * use and used or is removed, or the group is full
   */
  public function invite()
  {
    $invite = GroupingInvite::findUsable(Yii::$app->getSession()->get('invite_token'));
    return $invite !== null && $invite->hasSeat ? $invite : null;
  }

  /**
   * Sets grouping and groupingMatchedBy when the visitor has an
   * invite or the client IP alone matches a CIDR grouping filter.
   */
  public function previewIpGrouping()
  {
    if (($invite = $this->invite()) !== null) {
      $this->grouping = $invite->grouping_id;
      $this->groupingMatchedBy = 'INVITE';
      return;
    }
    // the invite stopped working after the visitor opened the link
    if (($token = Yii::$app->getSession()->get('invite_token')) !== null) {
      $closed = GroupingInvite::findUsable($token);
      Yii::$app->getSession()->remove('invite_token');
      Yii::$app->getSession()->setFlash('error', $closed !== null && $closed->grouping !== null ? $closed->closedMessage : \Yii::t('app', 'This invite link is not valid or has been used.'));
    }
    if (Yii::$app->sys->academic_grouping === false || Yii::$app->sys->signup_GroupingFilterValidator === false) {
      return;
    }
    $matchedBy = null;
    $grouping = \app\components\validators\GroupingFilterValidator::findGrouping((string) Yii::$app->request->userIp, '', '', $diverted, $message, $closedGrouping, $matchedBy);
    if ($grouping > 0 && $matchedBy === 'CIDR') {
      $this->grouping = $grouping;
      $this->groupingMatchedBy = $matchedBy;
    } elseif ($diverted && $matchedBy === 'CIDR') {
      $this->groupingClosed = true;
      $this->groupingFull = $closedGrouping;
    }
  }

  /**
   * Signs player up.
   *
   * @return Player The model of the new account
   */
  public function signup()
  {
    if (!$this->validate()) {
      Yii::error('Validation Error: ' . implode(",\n", $this->getErrorSummary(true)));
      throw new \Exception(\Yii::t('app', "Error processing request, validation failed!"), 1);
    }

    $player = new Player();
    $player->username = $this->username;
    $player->email = $this->email;
    $invite = $this->invite();
    if ($invite !== null) {
      $this->grouping = $invite->grouping_id;
    } elseif ($this->groupingMatchedBy === 'INVITE') {
      throw new \Exception(\Yii::t('app', 'This invite link is not valid or has been used.'), 1);
    }
    $player->academic = (int) $this->grouping;
    $player->fullname = $this->fullname;
    $player->setPassword($this->password);
    $player->generateAuthKey();

    if (\Yii::$app->sys->require_activation === true) {
      $player->active = 0;
      if ($player->saveNewPlayer() === false) {
        Yii::error('saveNewPlayer Error: ' . implode(",\n", $player->getErrorSummary(true)));
        throw new \Exception(\Yii::t('app', "Error processing request, failed to save new player!"), 1);
      }
      if ($player->generateEmailVerificationToken() === false) {
        throw new \Exception(\Yii::t('app', "Error processing request, failed to generate verification token!"), 1);
      }
    } else {
      $player->active = 1;
      if ($player->saveWithSsl() === false) {
        Yii::error('saveWithSsl Error: ' . implode(",\n", $player->getErrorSummary(true)));
        throw new \Exception(\Yii::t('app', "Error processing request, failed to save new player with SSL"), 1);
      }
      $player->genAvatar();
      $player->trigger(Player::NEW_PLAYER);
    }

    if (Yii::$app->sys->player_require_identification) {
      $ext = basename($this->identificationFile->getExtension());
      $this->identificationPath = Yii::getAlias("@webroot/identificationFiles/" . $player->profile->id . '.' . $ext);
      if (!$this->identificationFile->saveAs($this->identificationPath)) {
        throw new \Exception(\Yii::t('app', "Error processing request, failed to save identification file!"), 1);
      }
      $metadata = new \app\models\PlayerMetadata([
        'player_id' => $player->id,
        'affiliation' => $this->affiliation,
        'identificationFile' => $player->profile->id . '.' . $ext,
      ]);
      if (!$metadata->save()) {
        Yii::error('PlayerMetadata Error: ' . implode(",\n", $metadata->getErrorSummary(true)));
        throw new \Exception(\Yii::t('app', "Error processing request, failed to save player metadata!"), 1);
      }
    }

    if ($invite !== null) {
      if (!$invite->consume($player->id)) {
        throw new \Exception(\Yii::t('app', 'This invite link is not valid or has been used.'), 1);
      }
      Yii::$app->getSession()->remove('invite_token');
      // the first login must not go back to the invite link
      Yii::$app->getSession()->remove(Yii::$app->user->returnUrlParam);
    }

    $ip = ip2long(\Yii::$app->request->userIp);
    $player->profile->last->signup_ip = $ip === false ? null : $ip;
    $player->profile->last->signup_source = Yii::$app->getSession()->get('signup_source');
    Yii::$app->getSession()->remove('signup_source');
    $player->profile->last->save();

    if ($this->country !== null) {
      $player->profile->updateAttributes(['country' => $this->country]);
    }

    if (Yii::$app->getSession()->get('referred_by') !== null) {
      $pr = new PlayerRelation;
      $pr->player_id = Yii::$app->getSession()->get('referred_by');
      $pr->referred_id = $player->id;
      if (!$pr->save()) {
        Yii::error('PlayerRelation Error: ' . implode(",\n", $pr->getErrorSummary(true)));
      }
      Yii::$app->getSession()->remove('referred_by');
    }

    if (Yii::$app->sys->require_activation === true && !$this->sendEmail($player)) {
      throw new \Exception(\Yii::t('app', "Error processing request, failed to send verification email!"), 1);
    }

    return $player;
  }

  public function attributeLabels()
  {
    return [
      'terms_and_conditions' => \Yii::t('app', 'I accept the {event_name} <b><a href="/terms_and_conditions" target="_blank">Terms and Conditions</a></b>', ['event_name' => \Yii::$app->sys->event_name]),
      'mail_optin' => \Yii::t('app', '<abbr title="Check this if you would like to receive mail notifications from the platform. We will not use your email address to send you unsolicited emails.">I want to receive emails from {event_name}</abbr>', ['event_name' => \Yii::$app->sys->event_name]),
      'gdpr' => \Yii::t('app', 'I accept the {event_name} <b><a href="/privacy_policy" target="_blank">Privacy Policy</a></b>', ['event_name' => \Yii::$app->sys->event_name]),
    ];
  }


  /**
   * Sends confirmation email to player
   * @param Player $player player model to with email should be send
   * @return bool whether the email was sent
   */
  protected function sendEmail($player)
  {
    $name = Yii::$app->sys->player_require_approval ? 'pendingApproval' : 'emailVerify';
    $subject = \Yii::t('app', 'Account registration for {event_name}', ['event_name' => trim(Yii::$app->sys->event_name)]);
    $verifyLink = \Yii::$app->urlManager->createAbsoluteUrl(['site/verify-email', 'token' => $player->verification_token]);
    return $player->mailTemplate($name, $subject, ['verifyLink' => $verifyLink]);
  }
}
