<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\modules\settings\models\VpnIpWhitelist */
/* @var $form yii\widgets\ActiveForm */
?>

<div class="vpn-ip-whitelist-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'network')->textInput(['maxlength' => true])->hint('An IP address, IP/prefix (eg 203.0.113.0/24) or IP/netmask (eg 203.0.113.0/255.255.255.0)') ?>

    <?= $form->field($model, 'description')->textarea(['rows' => 6]) ?>

    <?= $form->field($model, 'ends_at')->textInput(['placeholder' => 'Y-m-d H:i:s'])->hint('Empty: the entry never expires') ?>

    <?= $form->field($model, 'product_id')->dropDownList(\app\modules\frontend\models\GroupingLimit::daysProducts(), ['prompt' => ''])->hint('Products with the <code>days</code> metadata. Fills Ends At with today plus that many days when Ends At is empty') ?>

    <div class="form-group">
        <?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
