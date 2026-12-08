<?php

use app\modules\frontend\models\GroupingFilter;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilter $model */
/** @var yii\widgets\ActiveForm $form */

$groupings = [];
for ($i = 0; $i < intval(Yii::$app->sys->academic_grouping); $i++) {
  $groupings[$i] = $i . ': ' . Yii::$app->sys->{'academic_' . $i . 'short'};
}
if ($groupings && $model->grouping !== null && $model->grouping !== '' && !isset($groupings[$model->grouping])) {
  $groupings[$model->grouping] = (string) $model->grouping;
}
?>

<div class="grouping-filter-form">

  <?php $form = ActiveForm::begin(); ?>

  <div class="row">
    <div class="col-md-9">
      <?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'priority')->textInput()->hint('The matching filter with the lowest priority wins') ?>
    </div>
  </div>

  <div class="row">
    <div class="col-md-3">
      <?= $form->field($model, 'filter')->dropDownList(GroupingFilter::filterTypes(), ['prompt' => '']) ?>
    </div>
    <div class="col-md-6">
      <?= $form->field($model, 'value')->textInput(['maxlength' => GroupingFilter::VALUE_MAX_LENGTH])->hint('CIDR: IPv4 network (eg <code>192.168.1.0/24</code>). EMAIL and USERNAME: full regexp with delimiters and flags (eg <code>/@mail\.edu$/i</code>)') ?>
    </div>
    <div class="col-md-3">
      <?php if ($groupings) : ?>
        <?= $form->field($model, 'grouping')->dropDownList($groupings, ['prompt' => ''])->hint('The grouping (academic) assigned to the player') ?>
      <?php else : ?>
        <?= $form->field($model, 'grouping')->textInput()->hint('The grouping (academic) assigned to the player') ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
