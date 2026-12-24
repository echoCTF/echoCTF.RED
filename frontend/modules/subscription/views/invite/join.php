<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $invite app\modules\subscription\models\GroupingInvite */

$title = Yii::t('app', 'Join {group}', ['group' => $invite->grouping->name]);
$this->title = Yii::$app->sys->event_name . ' ' . $title;
$this->_url = \yii\helpers\Url::to(['/subscription/invite/join', 'token' => $invite->token], 'https');
?>
<div class="invite-join text-center">
  <h2><?= Html::encode($title) ?></h2>
  <?php if (Yii::$app->user->isGuest) : ?>
    <p><?= Yii::t('app', 'Log in or register to join this group.') ?></p>
    <?= Html::a(Yii::t('app', 'Login'), ['/site/login'], ['class' => 'btn btn-primary']) ?>
    <?= Html::a(Yii::t('app', 'Register'), ['/site/register'], ['class' => 'btn btn-info']) ?>
  <?php else : ?>
    <p><?= Yii::t('app', 'Joining this group makes you leave your current one. If you are in a team you are removed from it, and if you own the team the team is deleted.') ?></p>
    <?= Html::a(Yii::t('app', 'Join'), ['/subscription/invite/join', 'token' => $invite->token], [
      'class' => 'btn btn-primary',
      'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Join this group?')],
    ]) ?>
  <?php endif; ?>
</div>
