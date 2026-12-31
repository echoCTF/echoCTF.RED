<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\modules\llm\models\AuditSessionJudgement;

/* @var $this yii\web\View */
/* @var $model app\modules\llm\models\AuditSessionJudgement */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="audit-session-judgement-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'audit_session_id')->textInput()->hint("The session that was judged, empty for a merged session") ?>

    <?= $form->field($model, 'audit_pair_id')->textInput()->hint("The merged session that was judged, empty for a session") ?>

    <?= $form->field($model, 'provider_name')->textInput(['maxlength' => true])->hint("The name of the provider that was asked") ?>

    <?= $form->field($model, 'model')->textInput(['maxlength' => true])->hint("The model that was asked") ?>

    <?= $form->field($model, 'verdict')->dropDownList(array_combine(AuditSessionJudgement::VERDICTS, AuditSessionJudgement::VERDICTS), ['prompt' => ''])->hint("Empty only when there is an error") ?>

    <?= $form->field($model, 'reasoning')->textarea(['rows' => 6])->hint("Why the LLM gave the verdict. Empty only when there is an error") ?>

    <?= $form->field($model, 'error')->textarea(['rows' => 3])->hint("Why there is no answer") ?>

    <?= $form->field($model, 'duration')->textInput()->hint("Seconds the request to the provider took, or all the requests of a session that was judged in parts, empty when it is not known") ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
