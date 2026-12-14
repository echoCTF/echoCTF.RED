<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\content\models\News */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="news-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'title')->textInput(['maxlength' => true])->hint('Category that this article belongs, supports HTML.') ?>
    <?= $form->field($model, 'category')->textInput(['maxlength' => true])->hint('Category that this article belongs, supports HTML.') ?>
    <?= $form->field($model, 'body')->textArea(['rows'=>5])->hint('The body of the news article, supports HTML and Markdown. Use <code>&lt!--TEASER--&gt;</code> to split large text.') ?>

    <?= $form->field($model, 'mailed_at')->textInput(['maxlength' => true, 'placeholder' => 'YYYY-MM-DD HH:MM:SS'])->hint('When this entry was mailed to the players that opted in to receive emails. Empty means it is waiting to be mailed (only new target news from the last 24 hours are mailed). Set a date to skip it.') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
