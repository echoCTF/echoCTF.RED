<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var yii\db\ActiveRecord $model */

$groupings = [];
foreach (\app\modules\frontend\models\Grouping::find()->where(['>', 'id', 0])->orderBy(['id' => SORT_ASC])->all() as $grouping) {
  $groupings[$grouping->id] = $grouping->id . ': ' . $grouping->name;
}
if ($model->single_use === null) {
  $model->single_use = 0;
}
?>

<div class="grouping-form">

  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'grouping_id')->dropDownList($groupings, ['prompt' => ''])->label(Yii::t('app', 'Grouping')) ?>
  <?= $form->field($model, 'single_use')->checkbox()->hint('Unchecked: any number of players can use the link, up to the grouping limit if it has one') ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
