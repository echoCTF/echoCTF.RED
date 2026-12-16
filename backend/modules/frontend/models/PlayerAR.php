<?php

namespace app\modules\frontend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use app\modules\activity\models\PlayerQuestion;
use app\modules\activity\models\PlayerTreasure;
use app\modules\activity\models\SpinQueue;
use app\modules\activity\models\Report;
use app\modules\activity\models\Stream;
use app\modules\activity\models\ArchivedStream;
use app\modules\gameplay\models\Hint;
use app\modules\gameplay\models\Finding;
use app\modules\gameplay\models\Treasure;
use yii\behaviors\AttributeTypecastBehavior;
use app\modules\activity\models\PlayerDisconnectQueue;
use app\modules\activity\models\WsToken;

/**
 * This is the model class for table "player".
 *
 * @property int $id
 * @property string $username
 * @property string $fullname
 * @property string $email
 * @property string $type
 * @property string $password
 * @property string $activkey
 * @property string $auth_key
 * @property int $created
 * @property int $active
 * @property int $academic
 * @property int $status
 * @property int $approval
 * @property int $totalBytes
 * @property int $bytesReceived
 * @property int $bytesSent
 * @property int $totalDuration
 * @property string $ts
 *
 * @property PlayerBadge[] $playerBadges
 * @property Badge[] $badges
 * @property PlayerFinding[] $playerFindings
 * @property Finding[] $findings
 * @property PlayerHint[] $playerHints
 * @property Hint[] $hints
 * @property PlayerMac[] $playerMacs
 * @property PlayerQuestion[] $playerQuestions
 * @property PlayerTreasure[] $playerTreasures
 * @property Treasure[] $treasures
 * @property Report[] $reports
 * @property Sessions[] $sessions
 * @property Sshkey $sshkey
 * @property Stream[] $streams
 * @property TeamPlayer $teamPlayer
 * @property Team $team
 * @property Profile $profile
 * @property PlayerSsl $playerSsl
 * @property PlayerSubscription $subscription
 * @property PlayerToken $apiToken
 * @property PlayerBandwidth[] $bandwidths
 * @property Abuser[] $abusers
 * @property Writeup[] $writeups
 * @property PlayerScoreMonthly[] $monthlyScores
 * @property WriteupRating[] $writeupRatings
 * @property PlayerTargetHelp[] $playerTargetHelps
 * @property PlayerCounterNf[] $countersNf
 * @property PlayerLast $playerLast
 * @property PlayerSpin $playerSpin
 * @property SpinQueue[] $spinQueue
 * @property SpinHistory[] $spinHistory
 * @property PlayerVpnHistory[] $vpnHistory
 * @property ArchivedStream[] $archivedStreams
 * @property TargetPlayerState[] $progressTargets
 * @property PlayerTargetTraffic[] $targetTraffic
 * @property PlayerRelation[] $referred
 * @property ChallengeSolver[] $challengeSolvers
 * @property Notification[] $notifications
 * @property PlayerScore $score
 * @property PlayerRank $rank
 * @property PlayerMetadata $metadata
 * @property PlayerLast $last
 * @property PlayerDisconnectQueue $disconnectQueue
 * @property TargetInstance[] $targetInstances
 * @property array $headshots
 * @property WsToken $wsToken
 * @property PlayerToken $emailToken
 * @property PlayerToken $passwordResetToken
 */
class PlayerAR extends \yii\db\ActiveRecord
{
  public $ovpn = null, $online = null, $last_seen = null;
  public $new_password;
  const STATUS_DELETED = 0;
  const STATUS_SUSPENDED = 1;
  const STATUS_UNVERIFIED = 8;
  const STATUS_INACTIVE = 9;
  const STATUS_ACTIVE = 10;
  const STATUSES = [0 => 'Deleted', 1 => 'Suspended', 8 => 'Unverified', 9 => 'Inactive', 10 => 'Active'];
  const APPROVAL = [4 => 'Rejection Mailed', 3 => 'Rejected', 2 => 'Approval Mailed', 1 => "Approved", 0 => "Pending",];

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'player';
  }
  public function behaviors()
  {
    return [
      'typecast' => [
        'class' => AttributeTypecastBehavior::class,
        'attributeTypes' => [
          'academic' => AttributeTypecastBehavior::TYPE_INTEGER,
          'active' => AttributeTypecastBehavior::TYPE_INTEGER,
          'status' => AttributeTypecastBehavior::TYPE_INTEGER,
        ],
        'typecastAfterValidate' => true,
        'typecastBeforeSave' => true,
        'typecastAfterFind' => true,
      ],
      [
        'class' => TimestampBehavior::class,
        'createdAtAttribute' => 'created',
        'updatedAtAttribute' => 'ts',
        'value' => new Expression('NOW()'),
      ],
    ];
  }
  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['username', 'email', 'fullname'], 'trim'],
      [['username', 'type', 'status', 'email'], 'required'],
      [['active', 'status', 'approval'], 'integer'],
      [['academic'], 'integer'],
      [['academic'], 'default', 'value' => 0],
      [['email'], 'filter', 'filter' => 'strtolower'],
      [['activkey'], 'string', 'max' => 43],
      [['auth_key'], 'string', 'max' => 32],
      [['type'], 'default', 'value' => 'offense'],
      [['status'], 'default', 'value' => self::STATUS_ACTIVE],
      [['activkey'], 'default', 'value' => '', 'on' => 'create'],
      [['username', 'email', 'new_password', 'activkey'], 'string', 'max' => 255],
      [['fullname'], 'string', 'max' => 128],
      [['username'], 'unique'],
      [['new_password', 'password'], 'safe'],
      [['email'], '\app\components\validators\PlayerEmailValidator', 'on' => ['extendedValidator']],
      [['activkey'], function ($attribute, $params) {
        if ($this->{$attribute} !== null && $this->active === 1 && $this->status = 10)
          $this->addError($attribute, '{attribute} must be empty when player active.');
      }, 'on' => ['validator', 'extendedValidator']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => 'ID',
      'username' => 'Username',
      'fullname' => 'Fullname',
      'email' => 'Email',
      'type' => 'Type',
      'password' => 'Password',
      'activkey' => 'Activkey',
      'created' => 'Created',
      'active' => 'Active',
      'academic' => 'Academic',
      'metadata.affiliation' => 'Affiliation',
      'status' => 'Status',
      'ts' => 'Ts',
    ];
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerBadges()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerBadge::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getAbusers()
  {
    return $this->hasMany(\app\modules\moderation\models\Abuser::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getWriteups()
  {
    return $this->hasMany(\app\modules\activity\models\Writeup::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getMonthlyScores()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerScoreMonthly::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getWriteupRatings()
  {
    return $this->hasMany(\app\modules\activity\models\WriteupRating::class, ['player_id' => 'id']);
  }

  public function getPlayerTargetHelps()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerTargetHelp::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getCountersNf()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerCounterNf::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getBadges()
  {
    return $this->hasMany(\app\modules\gameplay\models\Badge::class, ['id' => 'badge_id'])->viaTable('player_badge', ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerFindings()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerFinding::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getFindings()
  {
    return $this->hasMany(Finding::class, ['id' => 'finding_id'])->viaTable('player_finding', ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerHints()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerHint::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getHints()
  {
    return $this->hasMany(Hint::class, ['id' => 'hint_id'])->viaTable('player_hint', ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerLast()
  {
    return $this->hasOne(\app\modules\activity\models\PlayerLast::class, ['id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerSsl()
  {
    return $this->hasOne(PlayerSsl::class, ['player_id' => 'id']);
  }

  public function getPlayerSpin()
  {
    return $this->hasOne(PlayerSpin::class, ['player_id' => 'id']);
  }

  public function getSpinQueue()
  {
    return $this->hasMany(SpinQueue::class, ['player_id' => 'id']);
  }

  public function getSpinHistory()
  {
    return $this->hasMany(\app\modules\activity\models\SpinHistory::class, ['player_id' => 'id']);
  }

  public function getBandwidths()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerBandwidth::class, ['player_id' => 'id']);
  }
  public function getTotalBytes()
  {
    return (int) $this->getBandwidths()->sum('bytes_received + bytes_sent');
  }
  public function getBytesReceived()
  {
    return (int) $this->getBandwidths()->sum('bytes_received');
  }
  public function getBytesSent()
  {
    return (int) $this->getBandwidths()->sum('bytes_sent');
  }
  public function getTotalDuration()
  {
    return (int) $this->getBandwidths()->sum('duration');
  }

  public function getVpnHistory()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerVpnHistory::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerQuestions()
  {
    return $this->hasMany(PlayerQuestion::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerTreasures()
  {
    return $this->hasMany(PlayerTreasure::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getTreasures()
  {
    return $this->hasMany(Treasure::class, ['id' => 'treasure_id'])->viaTable('player_treasure', ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getReports()
  {
    return $this->hasMany(Report::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getSessions()
  {
    return $this->hasMany(\app\modules\activity\models\Sessions::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getProfile()
  {
    return $this->hasOne(Profile::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getStreams()
  {
    return $this->hasMany(Stream::class, ['player_id' => 'id'])
      ->select([
        'stream.*',
        new \yii\db\Expression('TIMESTAMPDIFF(SECOND, LAG(stream.ts) OVER (ORDER BY stream.ts), stream.ts) AS seconds_since_last')
      ])->orderBy(['ts' => SORT_DESC, 'id' => SORT_DESC]);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getArchivedStreams()
  {
    return $this->hasMany(ArchivedStream::class, ['player_id' => 'id'])->orderBy(['ts' => SORT_DESC, 'id' => SORT_DESC]);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getProgressTargets()
  {
    return $this->hasMany(\app\modules\activity\models\TargetPlayerState::class, ['player_id' => 'id']);
  }

  /**
   * Per target traffic counters of the player (player_target_traffic)
   * @return \yii\db\ActiveQuery
   */
  public function getTargetTraffic()
  {
    return $this->hasMany(\app\modules\activity\models\PlayerTargetTraffic::class, ['player_id' => 'id']);
  }


  /**
   * @return \yii\db\ActiveQuery
   */
  public function getReferred()
  {
    return $this->hasMany(PlayerRelation::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getChallengeSolvers()
  {
    return $this->hasMany(\app\modules\activity\models\ChallengeSolver::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getNotifications()
  {
    return $this->hasMany(\app\modules\activity\models\Notification::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getTeam()
  {
    return $this->hasOne(Team::class, ['owner_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getScore()
  {
    return $this->hasOne(\app\modules\activity\models\PlayerScore::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getRank()
  {
    if ($this->hasOne(\app\modules\activity\models\PlayerRank::class, ['player_id' => 'id'])->one() !== null)
      return $this->hasOne(\app\modules\activity\models\PlayerRank::class, ['player_id' => 'id']);
    else
      return new \app\modules\activity\models\PlayerRank;
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getTeamPlayer()
  {
    return $this->hasOne(TeamPlayer::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getMetadata()
  {
    return $this->hasOne(PlayerMetadata::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getLast()
  {
    return $this->hasOne(\app\modules\activity\models\PlayerLast::class, ['id' => 'id']);
  }

  /**
   * The warning that the account is about to be suspended for inactivity, null when the player was not warned.
   * @return \yii\db\ActiveQuery
   */
  public function getInactivityNotice()
  {
    return $this->hasOne(PlayerInactivityNotice::class, ['player_id' => 'id']);
  }

  /**
   * Why the player was suspended, null when there is no record.
   * @return \yii\db\ActiveQuery
   */
  public function getPlayerSuspend()
  {
    return $this->hasOne(PlayerSuspend::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getDisconnectQueue()
  {
    return $this->hasOne(PlayerDisconnectQueue::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getTargetInstances()
  {
    return $this->hasMany(\app\modules\infrastructure\models\TargetInstance::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getSubscription()
  {
    return $this->hasOne(\app\modules\sales\models\PlayerSubscription::class, ['player_id' => 'id']);
  }

  public function beforeSave($insert)
  {
    if ($this->auth_key == "") {
      $this->auth_key = Yii::$app->security->generateRandomString();
    }

    if ($this->new_password != "") {
      $this->password = Yii::$app->security->generatePasswordHash($this->new_password);
    }

    if (!$this->isNewRecord && array_key_exists('academic', $this->dirtyAttributes) === true) {
      if ($this->team !== null) {
        $this->team->academic = $this->academic; // change team group and remove members
        $this->team->save();
        TeamPlayer::deleteAll([
          'AND',
          ['team_id' => $this->team->id],
          ['!=', 'player_id', $this->id],
        ]);
        Yii::$app->session->setFlash("warning", Yii::t('app', "The team owned by the user changed category also. Any members got kicked out."));
      } elseif ($this->teamPlayer !== null && intval($this->teamPlayer->team->academic) != $this->academic) {
        $this->teamPlayer->delete();
        Yii::$app->session->setFlash("warning", Yii::t('app', "The player got removed from the team"));
      }
    }
    return parent::beforeSave($insert);
  }

  public static function find()
  {
    return new PlayerQuery(static::class);
  }

  public function getHeadshots()
  {
    $QUERY = "SELECT t.* FROM target AS t left join treasure as t2 on t2.target_id=t.id left join finding as t3 on t3.target_id=t.id LEFT JOIN player_treasure as t4 on t4.treasure_id=t2.id and t4.player_id=:player_id left join player_finding as t5 on t5.finding_id=t3.id and t5.player_id=:player_id GROUP BY t.id HAVING count(distinct t2.id)=count(distinct t4.treasure_id) AND count(distinct t3.id)=count(distinct t5.finding_id) ORDER BY t.ip,t.fqdn,t.name";
    $targets = Yii::$app->db->createCommand($QUERY, [':player_id' => $this->id])->queryAll();
    return $targets;
  }

  /**
   * {@inheritdoc}
   */
  public function getAuthKey()
  {
    return $this->auth_key;
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getApiToken()
  {
    return $this->hasOne(PlayerToken::class, ['player_id' => 'id'])->from(['apiToken' => PlayerToken::tableName()])->andWhere(['apiToken.type' => 'API']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getWsToken()
  {
    return $this->hasOne(WsToken::class, ['player_id' => 'id']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getEmailToken()
  {
    return $this->hasOne(PlayerToken::class, ['player_id' => 'id'])->from(['emailToken' => PlayerToken::tableName()])->andWhere(['emailToken.type' => 'email_verification']);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPasswordResetToken()
  {
    return $this->hasOne(PlayerToken::class, ['player_id' => 'id'])->from(['passwordResetToken' => PlayerToken::tableName()])->andWhere(['passwordResetToken.type' => 'password_reset']);
  }
}
