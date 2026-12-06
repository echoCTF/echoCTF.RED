<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSessionDeleted */
?>
<div class="audit-deleted-form">
  <?php $form = ActiveForm::begin(); ?>
  <?php if ($model->isNewRecord) : ?>
    <?= $form->field($model, 'bundle')->textInput(['maxlength' => true]) ?>
  <?php else : ?>
    <p><strong><?= Html::encode($model->bundle) ?></strong></p>
  <?php endif; ?>
  <?= $form->field($model, 'deleted_at')->textInput(['placeholder' => 'YYYY-MM-DD HH:MM:SS']) ?>
  <div class="form-group">
    <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
  </div>
  <?php ActiveForm::end(); ?>
</div>
