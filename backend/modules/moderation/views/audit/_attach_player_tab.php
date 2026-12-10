<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\widgets\sleifer\autocompleteAjax\AutocompleteAjax;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
?>
<div class="row pt-3">
  <?php if ($model->player_id === null) : ?>
  <div class="col-md-6">
    <h5>Attach session to player</h5>
    <?php $form = ActiveForm::begin(['action' => ['attach-player', 'id' => $model->id], 'options' => ['class' => 'd-flex gap-2 align-items-start']]); ?>
    <?= $form->field($model, 'player_id', ['options' => ['class' => 'flex-grow-1 mb-0']])->widget(AutocompleteAjax::class, [
      'multiple' => false,
      'url' => ['/frontend/player/ajax-search'],
      'options' => ['placeholder' => 'Find player by email, username, id or profile.'],
    ])->label(false) ?>
    <?= Html::submitButton('Attach to player', ['class' => 'btn btn-primary text-nowrap']) ?>
    <?php ActiveForm::end(); ?>
  </div>
  <?php endif; ?>
  <?php if ($model->target_id === null) : ?>
  <div class="col-md-6">
    <h5>Attach to target</h5>
    <?php $form = ActiveForm::begin(['action' => ['attach-target', 'id' => $model->id], 'options' => ['class' => 'd-flex gap-2 align-items-start']]); ?>
    <?= $form->field($model, 'target_id', ['options' => ['class' => 'flex-grow-1 mb-0']])->widget(AutocompleteAjax::class, [
      'multiple' => false,
      'url' => ['/infrastructure/target/ajax-search'],
      'options' => ['placeholder' => 'Find target by name or ip.'],
    ])->label(false) ?>
    <?= Html::submitButton('Attach to target', ['class' => 'btn btn-primary text-nowrap']) ?>
    <?php ActiveForm::end(); ?>
  </div>
  <?php endif; ?>
</div>
