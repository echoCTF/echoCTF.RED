<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\Grouping $model */
?>

<div class="grouping-form">

  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>
  <?= $form->field($model, 'long')->textInput(['maxlength' => true]) ?>
  <?= $form->field($model, 'short')->textInput(['maxlength' => true]) ?>
  <?= $form->field($model, 'icon')->textInput(['maxlength' => true]) ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
