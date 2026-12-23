<?php

namespace app\models;

use Yii;
use yii\helpers\Html;
use app\modules\target\models\Target;
use app\modules\game\models\Badge;
use app\components\formatters\RankFormatter;

/**
 * This is the model class for table "stream" implementing frontend methods.
 *
 * @property string $icon
 * @property string $prefix
 * @property string $suffix
 * @property string $defaultMessage
 */
class Stream extends StreamAR
{
  public $twitter = false;
  const MODEL_ICONS = [
    'abuse' => '<i class="fas fa-gavel" style="color: #FF1A00; font-size: 1.5em;" title="Abuse Penalty"></i>',
    'headshot' => '<i class="fas fa-skull" style="color: #FF1A00;font-size: 1.5em;" title="Target Headshot"></i>',
    'challenge' => '<i class="fas fa-tasks" style="color: #FF1A00; font-size: 1.5em;" title="Challenge Solve"></i>',
    'solution' => '<i class="fas fa-code" style="color: #FF1AFF; font-size: 1.5em;" title="Speed Programming Solution"></i>',
    'treasure' => '<i class="fas fa-flag text-danger" style="font-size: 1.5em;" title="Target Flag"></i>',
    'finding' => '<i class="fas fa-fingerprint" style="color: #FF7400; font-size: 1.5em;" title="Target Service"></i>',
    'question' => '<i class="fas fa-list-ul text-info" style="font-size: 1.5em;" title="Challenge Question"></i>',
    'team_player' => '<i class="fas fa-users" style="font-size: 1.5em;"></i>',
    'user' => '<i class="fas fa-user-ninja " style="color: #4096EE;font-size: 1.5em;" title="Player"></i>',
    'report' => '<i class="fas fa-clipboard-list" style="font-size: 1.5em;"></i>',
    'badge' => '<i class="fas fa-trophy" style="color: #C79810;font-size: 1.5em;" title="Badge"></i>',
    'player_target_help' => '<i class="fas fa-book-dead" style="color: #00fafeff;font-size: 1.5em;" title="Writeup"></i>'
  ];

  public $ts_ago;
  public $pub = true;

  public function getIcon()
  {
    if (array_key_exists($this->model, self::MODEL_ICONS))
      return self::MODEL_ICONS[$this->model];
  }

  public function getPrefix($showIcon = true)
  {
    if ($this->twitter) {
      if ($this->player->profile->isMine)
        return \Yii::t('app', "I");

      return sprintf("%s", $this->player->profile->twitterHandle);
    }
    if ($showIcon)
      return sprintf("<img src='/images/avatars/%s' class='rounded %s' width='25px'> <b>%s</b> %s", Html::encode($this->player->profile->avtr), RankFormatter::ordinalPlaceCss($this->player->profile->rank->id), $this->player->profile->link, $this->icon);
    else
      return sprintf("<img src='/images/avatars/%s' class='rounded %s' width='25px'> <b>%s</b>", Html::encode($this->player->profile->avtr), RankFormatter::ordinalPlaceCss($this->player->profile->rank->id), $this->player->profile->link);
  }

  public function Title(bool $pub = true)
  {
    return $this->pub ? $this->pubtitle : $this->title;
  }


  public function getFormatted(bool $pub = true)
  {
    if (!Yii::$app->user->isGuest && (Yii::$app->user->id === $this->player_id || Yii::$app->user->identity->isAdmin))
      $this->pub = false;
    return $this->{$this->model . 'Message'};
  }

  public function getSuffix()
  {
    if ($this->points != 0)
      return sprintf(\Yii::t('app', " for %d points"), $this->points);
    return "";
  }

  public function getSolutionMessage()
  {
    return sprintf("%s %s%s", $this->prefix, $this->title, $this->suffix);
  }
  public function getBadgeMessage()
  {
    return sprintf(\Yii::t('app', "%s got the badge [<code>%s</code>]%s"), $this->prefix, Badge::findOne(['id' => $this->model_id])->name, $this->suffix);
  }

  public function getPlayer_target_helpMessage()
  {
    return sprintf("%s activated writeups for [<code>%s</code>]%s", $this->getPrefix(false), Target::findOne(['id' => $this->model_id])->name, $this->suffix);
  }

  public function getAbuseMessage()
  {
    if (\Yii::$app->sys->team_required === true && $this->player->teamPlayer) {
      $prefix = sprintf(
        "<img src='/images/avatars/team/%s' class='rounded' width='25px'> <b>%s</b> %s",
        Html::encode($this->player->team->validLogo),
        Html::encode($this->player->team->name),
        $this->icon
      );
    } else {
      $prefix = sprintf(
        "<img src='/images/avatars/%s' class='rounded %s' width='25px'> <b>%s</b> %s",
        Html::encode($this->player->profile->avtr),
        RankFormatter::ordinalPlaceCss($this->player->profile->rank->id),
        $this->player->profile->link,
        $this->icon
      );
    }

    return sprintf("%s %s%s", $prefix, $this->title, $this->suffix);
  }

  public function getHeadshotMessage()
  {
    $headshot = \app\modules\game\models\Headshot::findOne(['target_id' => $this->model_id, 'player_id' => $this->player_id]);
    $fmt = \Yii::t('app', "%s managed to headshot");
    $first = "";
    if ($headshot->first)
      $first = " first";
    if (intval($headshot->target->timer) === 0 || intval($headshot->timer) === 0) {
      return sprintf("$fmt [<code>%s</code>]$first%s", $this->prefix, Html::a($headshot->target->name, ['/target/default/view', 'id' => $this->model_id]), $this->suffix);
    }

    return sprintf("$fmt [<code>%s</code>]$first, in <i title='%s' class='fas fa-stopwatch'></i> %s minutes%s", $this->prefix, Html::a($headshot->target->name, ['/target/default/view', 'id' => $this->model_id]), Yii::$app->formatter->asDuration($headshot->timer), number_format($headshot->timer / 60), $this->suffix);
  }

  public function getChallengeMessage()
  {
    $csolver = \app\modules\challenge\models\ChallengeSolver::findOne(['challenge_id' => $this->model_id, 'player_id' => $this->player_id]);
    if ($csolver->challenge->timer === 0)
      return sprintf(\Yii::t('app', "%s managed to complete the challenge [<code>%s</code>]%s"), $this->prefix, Html::a(\app\modules\challenge\models\Challenge::findOne(['id' => $this->model_id])->name, ['/challenge/default/view', 'id' => $this->model_id]), $this->suffix);

    return sprintf(\Yii::t('app', "%s managed to complete the challenge [<code>%s</code>] in <i title='%s' class='fas fa-stopwatch'></i> %s minutes%s"), $this->prefix, Html::a(\app\modules\challenge\models\Challenge::findOne(['id' => $this->model_id])->name, ['/challenge/default/view', 'id' => $this->model_id]), Yii::$app->formatter->asDuration($csolver->timer), number_format($csolver->timer / 60), $this->suffix);
  }

  public function getReportMessage()
  {
    return sprintf(\Yii::t('app', "%s Reported <b>%s</b>%s"), $this->prefix, $this->Title($this->pub), $this->suffix);
  }

  public function getQuestionMessage()
  {
    $qq = \app\modules\challenge\models\Question::find()->select(['question.id', 'question.name', 'challenge_id', 'challenge.name as challenge_name'])->joinWith('challenge')->where(['question.id' => $this->model_id])->createCommand()->rawSql;
    $q = \app\modules\challenge\models\Question::findBySql($qq)->one();
    return sprintf(\Yii::t('app', "%s Answered the question of <b>%s</b> [%s] %s"), $this->prefix, $q->challenge_name, $q->name, $this->suffix);
  }

  public function getFindingMessage()
  {
    return $this->defaultMessage;
  }

  public function getTreasureMessage()
  {
    return $this->defaultMessage;
  }

  public function getUserMessage()
  {
    return $this->defaultMessage;
  }

  public function getDefaultMessage()
  {
    return sprintf("%s %s%s", $this->prefix, $this->Title($this->pub), $this->suffix);
  }
}
