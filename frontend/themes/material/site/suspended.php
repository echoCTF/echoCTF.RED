<?php

/* @var $this yii\web\View */
/* @var $name string */
/* @var $message string */
/* @var $exception Exception */
/* @var $suspendMessage string|null */
/* @var $suspendType string|null */
/* @var $reactivateToken string|null */
use yii\helpers\Html;
use app\widgets\Noti;

$this->title=Yii::$app->sys->event_name.' Account Suspended';
?>
<div class="site-error">
      <div class="row">
        <div class="col-sm-4">
          <img src="/images/ohnoes.svg" class="rounded img-fluid" align="right" width="260vw"/>
        </div>
        <div class="col">
          <h1 class="text-danger"><b><?=\Yii::t('app','Look what you did!!!')?></b></h1>
          <h3 class="text-warning"><?=\Yii::t('app','You done messed up')?></h3>
          <?php if (!empty($suspendMessage)) : ?>
          <h3 class="text-info"><?=nl2br(Html::encode($suspendMessage))?></h3>
          <?php endif; ?>
          <?php if ($suspendType !== 'inactivity') : ?>
          <h3 class="text-light"><?=nl2br(Html::encode(Yii::$app->sys->suspended_message ?: \Yii::t('app','Your account has been suspended for violating our platform rules. Please contact our Discord support team to resolve this issue.')))?></h3>
          <?php endif; ?>
        </div>
      </div>
      <center>
        <?php if (!empty($reactivateToken)) : ?>
        <?=Html::beginForm(['/site/reactivate'], 'post', ['class' => 'mb-3'])?>
        <?=Html::hiddenInput('token', $reactivateToken)?>
        <?=Html::submitButton('<b><i class="fas fa-unlock"></i> '.\Yii::t('app', 'Reactivate my account').'</b>', ['class' => 'btn btn-lg btn-success text-dark'])?>
        <?=Html::endForm()?>
        <?php endif; ?>
        <?=Html::a('<b><i class="fas fa-backward"></i> '.\Yii::t('app','Go back').'</b>',['/site/index'],['class'=>'btn btn-lg btn-primary text-dark'])?>
      </center>

</div>
