<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\widgets\sleifer\autocompleteAjax\AutocompleteAjax;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\PlayerSuspend $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="player-suspend-form">

  <?php $form = ActiveForm::begin(); ?>

  <?php if ($model->isNewRecord) : ?>
    <?= $form->field($model, 'player_id')->widget(AutocompleteAjax::class, [
      'multiple' => false,
      'url' => ['/frontend/player/ajax-search'],
      'options' => ['placeholder' => 'Find player by email, username, id or profile.']
    ])->hint('The player to suspend. Saving sets the status of the player to suspended.') ?>
  <?php endif; ?>

  <?= $form->field($model, 'message')->textarea(['rows' => 4])->hint('Shown to the player on the suspended page, together with the default message') ?>

  <?= $form->field($model, 'reason')->textarea(['rows' => 4])->hint('Only administrators can see this') ?>

  <?= $form->field($model, 'type')->dropDownList(\app\modules\frontend\models\PlayerSuspend::types())->hint('Inactivity is the type set by the player/suspend-inactive command, the suspended player can reactivate the account on their own') ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
