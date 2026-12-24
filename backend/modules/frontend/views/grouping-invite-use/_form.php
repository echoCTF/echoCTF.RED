<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var yii\db\ActiveRecord $model */

$invites = [];
foreach (\app\modules\frontend\models\GroupingInvite::find()->with('grouping')->orderBy(['id' => SORT_ASC])->all() as $invite) {
  $invites[$invite->id] = $invite->id . ': ' . ($invite->grouping === null ? $invite->grouping_id : $invite->grouping->name);
}
?>

<div class="grouping-form">

  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'invite_id')->dropDownList($invites, ['prompt' => ''])->label(Yii::t('app', 'Invite')) ?>
  <?= $form->field($model, 'player_id')->textInput()->label(Yii::t('app', 'Player ID')) ?>
  <?= $form->field($model, 'used_at')->textInput(['placeholder' => 'Y-m-d H:i:s'])->hint('Empty: now') ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
