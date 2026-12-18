<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\content\models\News */
/* @var $form yii\widgets\ActiveForm */

$groupings = [];
for ($i = 0; $i < intval(Yii::$app->sys->academic_grouping); $i++) {
  $groupings[$i] = $i . ': ' . Yii::$app->sys->{'academic_' . $i . 'short'};
}
if ($model->grouping !== null && !isset($groupings[$model->grouping])) {
  $groupings[$model->grouping] = (string) $model->grouping;
}
?>

<div class="news-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'title')->textInput(['maxlength' => true])->hint('Category that this article belongs, supports HTML.') ?>
    <?= $form->field($model, 'category')->textInput(['maxlength' => true])->hint('Category that this article belongs, supports HTML.') ?>
    <?= $form->field($model, 'body')->textArea(['rows'=>5])->hint('The body of the news article, supports HTML and Markdown. Use <code>&lt!--TEASER--&gt;</code> to split large text. To link a Discord channel use <code>&lt;discord what=channel id=CHANNEL_ID title="#channel-name"&gt;</code>, it is sent to Discord as a channel mention and shown as the title on the platform.') ?>

    <?= $form->field($model, 'grouping')->dropDownList($groupings, ['prompt' => 'All'])->hint('Only the players of this grouping (academic) see and get mailed this entry. Empty (All) means it is visible to everyone.') ?>
    <?= $form->field($model, 'mailed_at')->textInput(['maxlength' => true, 'placeholder' => 'YYYY-MM-DD HH:MM:SS'])->hint('When this entry was mailed to the players that opted in to receive emails. Empty means it is waiting to be mailed (only new target news from the last 24 hours are mailed). Set a date to skip it.') ?>

    <?php if (Yii::$app->sys->discord_news_webhook !== false && trim(Yii::$app->sys->discord_news_webhook) !== ""): ?>
    <?= $form->field($model, 'post_to_discord')->checkbox()->hint('Post this news entry to the discord news webhook after saving.') ?>
    <?php endif; ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
