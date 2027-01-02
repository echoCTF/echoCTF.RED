<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\modules\llm\models\LlmProvider;

/* @var $this yii\web\View */
/* @var $model app\modules\llm\models\LlmProvider */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="llm-provider-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'name')->textInput(['maxlength' => true,'placeholder'=>'Claude Opus'])->hint("The name shown in the lists where a provider is chosen") ?>

    <?= $form->field($model, 'type')->dropDownList(LlmProvider::TYPES)->hint("The API the provider speaks") ?>

    <?= $form->field($model, 'base_url')->textInput(['maxlength' => true,'placeholder'=>'http://127.0.0.1:11434/v1'])->hint("Address of the API. Leave empty for OpenAI and Anthropic. For an OpenAI compatible provider <code>/chat/completions</code> is added to it, so it usually ends in <code>/v1</code>. For an Anthropic compatible one <code>/v1/messages</code> is added") ?>

    <?= $form->field($model, 'api_key')->textInput(['maxlength' => true])->hint("Required for OpenAI and Anthropic, empty when a compatible provider needs none") ?>

    <?= $form->field($model, 'model')->textInput(['maxlength' => true,'placeholder'=>'claude-opus-5-6'])->hint("The model name as the provider expects it. Add one entry for each model") ?>

    <?= $form->field($model, 'context_tokens')->textInput(['maxlength' => true,'placeholder'=>'200000'])->hint("Context size of the model in tokens. A session that does not fit is judged in parts") ?>

    <?= $form->field($model, 'max_output_tokens')->textInput(['maxlength' => true,'placeholder'=>'16000'])->hint("Longest answer in tokens. For a model that thinks first, the thinking counts too") ?>

    <?= $form->field($model, 'timeout')->textInput(['maxlength' => true,'placeholder'=>'120'])->hint("Seconds to wait for an answer, 0 waits with no limit") ?>

    <?= $form->field($model, 'disable_thinking')->checkbox()->hint("Ask the model to answer without thinking first. The model has to support it") ?>

    <?= $form->field($model, 'parameters')->textarea(['rows' => 4,'placeholder'=>'{"reasoning_effort": "low"}'])->hint("JSON object with other fields to add to each request, as the API of the provider expects them. A field that the request already has is replaced") ?>

    <?= $form->field($model, 'prompt')->textarea(['rows' => 10])->hint("What the model is told to do with a session. How it has to answer is added to it") ?>

    <?= $form->field($model, 'enabled')->checkbox()->hint("Can the provider be chosen?") ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
