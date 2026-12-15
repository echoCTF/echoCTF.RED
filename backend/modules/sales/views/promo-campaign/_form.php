<?php

use app\modules\sales\models\PromoCampaign;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\PromoCampaign $model */
/** @var yii\widgets\ActiveForm $form */

$locked = $model->isLocked;
?>
<div class="promo-campaign-form">
  <?php $form = ActiveForm::begin(); ?>

  <?php if ($locked): ?>
    <div class="alert alert-info"><?= Yii::t('app', 'The codes were generated in Stripe, only the players query can change.') ?></div>
  <?php endif; ?>

  <?= $form->field($model, 'name')->textInput(['maxlength' => true, 'disabled' => $locked, 'placeholder' => 'JUN-EMAIL-A'])
    ->hint(Yii::t('app', 'Uppercase letters, digits and dashes. Each code is this name, a dash and 6 random characters.')) ?>

  <?= $form->field($model, 'query_id')->dropDownList(PromoCampaign::queryOptions(), ['prompt' => Yii::t('app', 'Choose the saved query')])
    ->hint(Yii::t('app', 'The saved queries of the group "Player email lists". Every player in the result gets a code. The query must return a player_id column (the id never changes) or a username column. player_id is used when both are returned.')) ?>

  <?= $form->field($model, 'percent_off')->textInput(['maxlength' => true, 'disabled' => $locked])
    ->hint(Yii::t('app', 'The discount of the first charge, for example 10.')) ?>

  <?= $form->field($model, 'productList')->dropDownList(PromoCampaign::productOptions($model->productList), ['multiple' => true, 'size' => 8, 'disabled' => $locked])
    ->hint(Yii::t('app', 'Optional, the active products of the platform. Select none for all products, hold Ctrl (or Cmd) to select several.')) ?>

  <?= $form->field($model, 'expires_at')->textInput(['maxlength' => true, 'disabled' => $locked, 'placeholder' => '2027-06-30 23:59:59'])
    ->hint(Yii::t('app', 'Optional, UTC. Empty means the codes never expire.')) ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>
</div>
