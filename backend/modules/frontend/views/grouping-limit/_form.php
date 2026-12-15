<?php

use app\modules\frontend\models\GroupingLimit;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingLimit $model */

$groupings = [];
for ($i = 0; $i < intval(Yii::$app->sys->academic_grouping); $i++) {
  $groupings[$i] = $i . ': ' . Yii::$app->sys->{'academic_' . $i . 'short'};
}
if ($groupings && $model->grouping !== null && $model->grouping !== '' && !isset($groupings[$model->grouping])) {
  $groupings[$model->grouping] = (string) $model->grouping;
}
if ($model->isNewRecord && $model->ends_from_product === null) {
  $model->ends_from_product = 1;
}
if ($model->isNewRecord && $model->notify_email === null) {
  $model->notify_email = 1;
}
if ($model->isNewRecord && $model->notify_discord === null) {
  $model->notify_discord = 1;
}
if ($model->isNewRecord && $model->warning_template === null) {
  $model->warning_template = GroupingLimit::DEFAULT_WARNING_TEMPLATE;
}
if ($model->isNewRecord && $model->full_template === null) {
  $model->full_template = GroupingLimit::DEFAULT_FULL_TEMPLATE;
}
$templates = GroupingLimit::templateNames();
if ($model->isNewRecord && $model->message === null) {
  $model->message = GroupingLimit::defaultMessage((bool) $model->strict);
}
$strictMessage = json_encode(GroupingLimit::defaultMessage(true));
$notStrictMessage = json_encode(GroupingLimit::defaultMessage(false));
$this->registerJs(<<<JS
(function () {
  var strictBox = document.getElementById('groupinglimit-strict');
  var message = document.getElementById('groupinglimit-message');
  var texts = {on: $strictMessage, off: $notStrictMessage};
  if (!strictBox || !message) { return; }
  strictBox.addEventListener('change', function () {
    // only swap the text while it is still one of the defaults
    if (message.value === texts.on || message.value === texts.off) {
      message.value = strictBox.checked ? texts.on : texts.off;
    }
  });
})();
JS);
?>

<div class="grouping-limit-form">

  <?php $form = ActiveForm::begin(); ?>

  <div class="row">
    <div class="col-md-3">
      <?php if ($groupings) : ?>
        <?= $form->field($model, 'grouping')->dropDownList($groupings, ['prompt' => '']) ?>
      <?php else : ?>
        <?= $form->field($model, 'grouping')->textInput() ?>
      <?php endif; ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'product_id')->dropDownList(GroupingLimit::licenseProducts(), ['prompt' => ''])->hint('Products with the <code>players</code> metadata. Leave Max players empty to take it from the product (<code>players</code>)') ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'max_players')->textInput() ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'ends_at')->textInput(['placeholder' => 'Y-m-d H:i:s'])->hint('Empty: the limit never ends') ?>
      <?= $form->field($model, 'ends_from_product')->checkbox()->hint('Checked: Ends at is set from the <code>days</code> metadata of the product when you save. Unchecked: the value above is used, empty never ends') ?>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <?= $form->field($model, 'strict')->checkbox()->hint('Strict: when the group is full the signup is refused. Not strict: the new player is put in group 0') ?>
    </div>
  </div>

  <div class="row">
    <div class="col-md-12">
      <?= $form->field($model, 'message')->textarea(['rows' => 3, 'maxlength' => 1000])->hint('Optional. The whole text the player sees when the group is full, in both the strict and the not strict case. It starts with the default text and follows the Strict checkbox until you edit it. Empty: the default text is used') ?>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <?= $form->field($model, 'admin_email')->textInput(['maxlength' => true, 'placeholder' => 'admin@example.com'])->hint('Optional. The group administrator, also receives the notices when the group reaches 90% of its limit and when it is full') ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'notified_warning_at')->textInput(['disabled' => true])->hint('Filled when the 90% notice is sent') ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'notified_full_at')->textInput(['disabled' => true])->hint('Filled when the full notice is sent') ?>
    </div>
  </div>

  <div class="row">
    <div class="col-md-3">
      <?= $form->field($model, 'notify_email')->checkbox()->hint('Send the notices by email to the Sales email and to the group administrator email. Unchecked: no email is sent') ?>
    </div>
    <div class="col-md-3">
      <?= $form->field($model, 'notify_discord')->checkbox()->hint('Send the notices to the Sales Discord Webhook and to the Discord webhook below. Unchecked: no Discord message is sent') ?>
    </div>
    <div class="col-md-6">
      <?= $form->field($model, 'discord_webhook')->textInput(['maxlength' => true, 'placeholder' => 'https://discord.com/api/webhooks/...'])->hint('Optional. A Discord webhook of the customer or of a channel for this group, it receives the same Discord notice') ?>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <?= $form->field($model, 'warning_template')->dropDownList($templates, ['prompt' => Yii::t('app', 'Default ({t})', ['t' => GroupingLimit::DEFAULT_WARNING_TEMPLATE])])->hint('Email template of the notice sent when the group reaches 90% of its limit (Content, Email Templates). Create a template to use a different text for this customer') ?>
    </div>
    <div class="col-md-6">
      <?= $form->field($model, 'full_template')->dropDownList($templates, ['prompt' => Yii::t('app', 'Default ({t})', ['t' => GroupingLimit::DEFAULT_FULL_TEMPLATE])])->hint('Email template of the notice sent when the group is full') ?>
    </div>
  </div>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
  </div>

  <?php ActiveForm::end(); ?>

</div>
