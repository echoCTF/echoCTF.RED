<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var yii\db\ActiveRecord $model */

$groupings = [];
foreach (\app\modules\frontend\models\Grouping::find()->where(['not', ['player_id' => null]])->orderBy(['id' => SORT_ASC])->all() as $grouping) {
  $groupings[$grouping->id] = $grouping->id . ': ' . $grouping->name;
}
?>

<div class="grouping-form">

  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'grouping_id')->dropDownList($groupings, ['prompt' => ''])->label(Yii::t('app', 'Grouping')) ?>
  <?= $form->field($model, 'filter')->dropDownList(['CIDR' => 'CIDR', 'EMAIL' => 'EMAIL', 'USERNAME' => 'USERNAME'], ['prompt' => '']) ?>
  <?= $form->field($model, 'value')->textInput(['maxlength' => 100]) ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
