<?php

use app\modules\frontend\models\GroupingFilter;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilterSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="grouping-filter-search">

  <?php $form = ActiveForm::begin([
    'action' => ['index'],
    'method' => 'get',
  ]); ?>

  <?= $form->field($model, 'id') ?>

  <?= $form->field($model, 'name') ?>

  <?= $form->field($model, 'filter')->dropDownList(GroupingFilter::filterTypes(), ['prompt' => '']) ?>

  <?= $form->field($model, 'value') ?>

  <?= $form->field($model, 'grouping') ?>

  <?= $form->field($model, 'priority') ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
