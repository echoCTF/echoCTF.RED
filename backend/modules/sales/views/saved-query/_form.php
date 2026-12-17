<?php

use app\widgets\sleifer\autocompleteAjax\AutocompleteAjax;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\SavedQuery $model */
?>
<div class="saved-query-form">
  <?php $form = ActiveForm::begin(); ?>

  <?= $form->field($model, 'id')->textInput(['maxlength' => true, 'disabled' => !$model->isNewRecord, 'placeholder' => 'P4'])
    ->hint(Yii::t('app', 'Uppercase letters and digits, starting with a letter. The key cannot change after the query is saved.')) ?>

  <?= $form->field($model, 'query_group')->widget(AutocompleteAjax::class, [
    'multiple' => false,
    'url' => ['/sales/saved-query/ajax-search'],
    'options' => ['placeholder' => 'Find a group or type a new one.'],
  ])->hint(Yii::t('app', 'The heading the query is listed under. Choose one of the existing groups or type a new name and choose "New group". The promo campaigns offer the queries of the group "{group}".', ['group' => \app\modules\sales\models\PromoCampaign::QUERY_GROUP])) ?>

  <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>

  <?= $form->field($model, 'description')->textarea(['rows' => 3]) ?>

  <?= $form->field($model, 'query_sql')->textarea(['rows' => 14, 'style' => 'font-family: monospace;'])
    ->hint(Yii::t('app', 'One SELECT statement. It is checked with the database when saved and always runs in a read only transaction. Queries of the group "{group}" must return a player_id column (preferred, the id never changes) or a username column, the promo campaigns match the codes to the players by it.', ['group' => \app\modules\sales\models\PromoCampaign::QUERY_GROUP])) ?>

  <?= $form->field($model, 'show_chart')->checkbox()
    ->hint(Yii::t('app', 'Draw a chart of the rows on the Run page when they can be drawn. Untick to show the table only.')) ?>

  <div class="form-group">
    <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    <?= Html::a(Yii::t('app', 'Cancel'), ['list'], ['class' => 'btn btn-secondary']) ?>
  </div>

  <?php ActiveForm::end(); ?>
</div>
