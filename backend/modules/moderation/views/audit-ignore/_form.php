<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditTargetIgnore */
?>
<div class="audit-ignore-form">
  <?php $form = ActiveForm::begin(); ?>
  <?= $form->field($model, 'target_id')->input('number', ['min' => 1])->hint('Leave empty to apply the entry to every target.') ?>
  <?= $form->field($model, 'command')->textarea(['rows' => 2, 'class' => 'form-control font-monospace'])->hint('The command line as the commands list shows it, the argv joined by spaces. Matched exactly, or as a regular expression when the box below is checked.') ?>
  <?= $form->field($model, 'description')->textInput(['maxlength' => 255])->hint('What the entry is for, for the moderators.') ?>
  <?= $form->field($model, 'exe')->textInput(['maxlength' => 255, 'class' => 'form-control font-monospace'])->hint('The binary that ran, as the Commands tab shows it in the exe column. Leave empty for any.') ?>
  <?= $form->field($model, 'uid')->input('number', ['min' => 0])->hint('The user id that ran it. Leave empty for any, 0 is root.') ?>
  <?= $form->field($model, 'regex')->checkbox()->hint('A Python regular expression searched in the command line, anchor it with ^ and $ to match the whole line.') ?>
  <?= $form->field($model, 'tree')->checkbox()->hint('Also leave out the execs linked to the match by exact parent pid, or through the parents chain of bundle_version 3.') ?>
  <div class="form-group">
    <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
  </div>
  <?php ActiveForm::end(); ?>
</div>
