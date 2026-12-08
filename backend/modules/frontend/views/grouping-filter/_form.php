<?php

use app\modules\frontend\models\GroupingFilter;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilter $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="grouping-filter-form">

  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

  <?= $form->field($model, 'filter')->dropDownList(GroupingFilter::filterTypes(), ['prompt' => '']) ?>

  <?= $form->field($model, 'value')->textInput(['maxlength' => GroupingFilter::VALUE_MAX_LENGTH])->hint('CIDR: IPv4 network (eg <code>192.168.1.0/24</code>). EMAIL and USERNAME: full regexp with delimiters and flags (eg <code>/@mail\.edu$/i</code>)') ?>

  <?= $form->field($model, 'grouping')->textInput()->hint('The grouping (academic) assigned to the player') ?>

  <?= $form->field($model, 'priority')->textInput()->hint('The matching filter with the lowest priority wins') ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
