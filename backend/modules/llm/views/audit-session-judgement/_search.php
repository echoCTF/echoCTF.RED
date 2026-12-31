<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\llm\models\AuditSessionJudgementSearch */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="audit-session-judgement-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => [
            'data-pjax' => 1
        ],
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'audit_session_id') ?>

    <?= $form->field($model, 'audit_pair_id') ?>

    <?= $form->field($model, 'provider_name') ?>

    <?= $form->field($model, 'model') ?>

    <?php // echo $form->field($model, 'verdict') ?>

    <?php // echo $form->field($model, 'reasoning') ?>

    <?php // echo $form->field($model, 'error') ?>

    <?php // echo $form->field($model, 'duration') ?>

    <?php // echo $form->field($model, 'created_at') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton(Yii::t('app', 'Reset'), ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
