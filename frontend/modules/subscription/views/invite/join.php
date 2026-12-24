<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $invite app\modules\subscription\models\GroupingInvite */

$title = Yii::t('app', 'Join {group}', ['group' => $invite->grouping->name]);
$this->title = Yii::$app->sys->event_name . ' ' . $title;
$this->_url = \yii\helpers\Url::to(['/subscription/invite/join', 'token' => $invite->token], 'https');
?>
<div class="invite-join row justify-content-center">
  <div class="col-md-8 col-lg-6 col-xl-5">
    <div class="card bg-dark text-center">
      <div class="card-body p-4">
        <i class="fas fa-users fa-3x text-primary mb-3"></i>
        <p class="text-muted mb-1"><?= Yii::t('app', 'You have been invited to join') ?></p>
        <h2 class="font-weight-bold text-break mt-0 mb-3"><?= Html::encode($invite->grouping->name) ?></h2>
        <p class="mb-4"><?= Yii::t('app', 'A group is its own space on the platform. Its members see only each other on the leaderboards, team list and target activity, and team up only with each other.') ?></p>
        <?php if (Yii::$app->user->isGuest) : ?>
          <p><?= Yii::t('app', 'Log in or register to join this group.') ?></p>
          <?= Html::a(Yii::t('app', 'Login'), ['/site/login'], ['class' => 'btn btn-primary btn-block']) ?>
          <?= Html::a(Yii::t('app', 'Register'), ['/site/register'], ['class' => 'btn btn-info btn-block']) ?>
        <?php else : ?>
          <div class="alert alert-warning text-left text-dark">
            <b><?= Yii::t('app', 'Before you join') ?></b>
            <ul class="mb-0 pl-3">
              <li><?= Yii::t('app', 'You leave your current group.') ?></li>
              <li><?= Yii::t('app', 'If you are in a team, you are removed from it.') ?></li>
              <li><?= Yii::t('app', 'If you own the team, the team is deleted.') ?></li>
            </ul>
          </div>
          <?= Html::a(Yii::t('app', 'Join'), ['/subscription/invite/join', 'token' => $invite->token], [
            'class' => 'btn btn-primary btn-block btn-lg',
            'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Join this group?')],
          ]) ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
