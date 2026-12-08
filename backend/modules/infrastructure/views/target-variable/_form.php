<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\widgets\sleifer\autocompleteAjax\AutocompleteAjax;
use yii\helpers\ArrayHelper;
use app\modules\gameplay\models\Target;

/* @var $this yii\web\View */
/* @var $model app\modules\gameplay\models\TargetVariable */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="target-variable-form">

    <?php $form=ActiveForm::begin();?>

    <?= $form->field($model, 'target_id')->widget(AutocompleteAjax::class, [
        'multiple' => false,
        'url' => ['/infrastructure/target/ajax-search'],
        'options' => ['placeholder' => 'Find target by name or ip.']
    ])->label('Target') ?>

    <?= $form->field($model, 'key')->textInput(['maxlength' => true])->hint('The name of the environment variable for the target chosen above') ?>

    <?= $form->field($model, 'val')->textInput(['maxlength' => true])->hint('The desired value of the variable above') ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end();?>

</div>
