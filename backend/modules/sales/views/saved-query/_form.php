<?php

use app\modules\sales\models\SavedQuery;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\SavedQuery $model */
?>
<div class="saved-query-form">
  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'id')->textInput(['maxlength' => true, 'disabled' => !$model->isNewRecord, 'placeholder' => 'P4'])
    ->hint(Yii::t('app', 'Uppercase letters and digits, starting with a letter. The key cannot change after the query is saved.')) ?>

  <?= $form->field($model, 'query_group')->textInput(['maxlength' => true, 'list' => 'query-groups'])
    ->hint(Yii::t('app', 'The heading the query is listed under. Choose one of the existing groups or type a new one. The promo campaigns offer the queries of the group "{group}".', ['group' => \app\modules\sales\models\PromoCampaign::QUERY_GROUP])) ?>
  <datalist id="query-groups">
    <?php foreach (SavedQuery::groups() as $group): ?>
      <option value="<?= Html::encode($group) ?>">
    <?php endforeach; ?>
  </datalist>

  <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>

  <?= $form->field($model, 'description')->textarea(['rows' => 3]) ?>

  <?= $form->field($model, 'query_sql')->textarea(['rows' => 14, 'style' => 'font-family: monospace;'])
    ->hint(Yii::t('app', 'One SELECT statement. It is checked with the database when saved and always runs in a read only transaction.')) ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    <?= Html::a(Yii::t('app', 'Cancel'), ['list'], ['class' => 'btn btn-secondary']) ?>
  </div>

  <?php ActiveForm::end(); ?>
</div>
