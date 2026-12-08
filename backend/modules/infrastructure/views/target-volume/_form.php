<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\widgets\sleifer\autocompleteAjax\AutocompleteAjax;
use yii\helpers\ArrayHelper;
use app\modules\gameplay\models\Target;

/* @var $this yii\web\View */
/* @var $model app\modules\gameplay\models\TargetVolume */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="target-volume-form">

    <?php $form=ActiveForm::begin();?>

    <?= $form->field($model, 'target_id')->widget(AutocompleteAjax::class, [
        'multiple' => false,
        'url' => ['/infrastructure/target/ajax-search'],
        'options' => ['placeholder' => 'Find target by name or ip.']
    ])->label('Target') ?>

    <?= $form->field($model, 'volume')->textInput(['maxlength' => true])->hint('The host server directory you want to make available to the target(docker)') ?>

    <?= $form->field($model, 'bind')->textInput(['maxlength' => true])->hint('The directory, within the target(docker), the volume above will be available to') ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end();?>

</div>
