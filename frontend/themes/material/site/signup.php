<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \frontend\models\SignupForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use yii\captcha\Captcha;

$this->title = \Yii::$app->sys->event_name . ' ' . \Yii::t('app', 'Signup');
$this->registerJsFile("@web/js/plugins/jquery.pwstrength.js", [
  'depends' => [
    \yii\web\JqueryAsset::class
  ]
]);

?>
<div class="site-signup">
  <div class="body-content">
    <h2><?= Html::encode($this->title) ?></h2>
    <p class="text-primary"><?= \Yii::t('app', 'Please fill out the following fields to register for an <code style="color: red">{event_name}</code> account', ['event_name' => Html::encode(\Yii::$app->sys->event_name)]) ?></p>
    <p class="text-warning"><?= \Yii::t('app', 'All our email communications come from the following address:') ?> <small><code class="text-warning"><?= \app\widgets\Obfuscator::widget(['email' => Html::encode(Yii::$app->sys->mail_from)]) ?></code></small></p>
    <div class="row">
      <?= $this->render('_referrer_card', ['referred' => $referred]); ?>
      <div class="col-lg-5">
        <?php $form = ActiveForm::begin(['id' => 'form-signup', 'options' => ['enctype' => 'multipart/form-data']]); ?>
        <?php if ($model->groupingMatchedBy !== null): ?>
        <div style="border:2px solid #94c11f;border-radius:6px;padding:1rem 1.25rem .25rem;margin-bottom:1.5rem;background:rgba(148,193,31,.08)">
          <h5 class="text-primary" style="font-weight:500"><?= \Yii::t('app', 'Your current {matched} will add you to the {group} category.', ['matched' => ['CIDR' => 'IP', 'EMAIL' => 'email', 'USERNAME' => 'username'][$model->groupingMatchedBy], 'group' => Html::encode(\Yii::$app->sys->{'academic_' . $model->grouping . 'long'})]) ?></h5>
          <?= $form->field($model, 'groupingConfirm')->checkbox(['value' => $model->grouping, 'labelOptions' => ['style' => 'color:#fff'], 'label' => \Yii::t('app', 'I understand')]) ?>
        </div>
        <?php endif; ?>
        <?php if(Yii::$app->sys->player_require_identification === true):?>
        <?= $form->field($model, 'fullname')->textInput(['autofocus' => true])->label('Full name')  ?>

        <?= $form->field($model, 'affiliation')->textInput()->label("Affiliation")  ?>

        <?= $form->field($model, 'identificationFile')->fileInput()->hint('<small class="text-warning">Attach proof of identification (accepted formats: pdf, png, jpeg)</small>')->label('Identification', ['class' => 'btn btn-raised btn-round btn-info btn-file']) ?>
        <?php endif;?>
        <?= $form->field($model, 'username')->textInput(['autofocus' => true]) ?>

        <?= $form->field($model, 'email')->hint('<small class="text-warning">' . \Yii::t('app', 'We will email instructions to activate your account once registered.') . '</small>') ?>

        <?= $form->field($model, 'password')->passwordInput() ?>

        <?php echo $form->field($model, 'captcha')->widget(\yii\captcha\Captcha::class, ['options' => ['placeholder' => 'enter captcha code', 'autocomplete' => 'off']])->label(false)->hint('<small class="text-warning">You can click on the image to load a new captcha code.</small>') ?>

        <p><small><?= \Yii::t('app', 'By signing up you accept the {event_name} <b><a href="/terms_and_conditions" target="_blank">Terms and Conditions</a></b> and <b><a href="/privacy_policy" target="_blank">Privacy Policy</a></b>.', ['event_name' => \Yii::$app->sys->{"event_name"}]) ?></small></p>
        <div class="form-group">
          <?= Html::submitButton(\Yii::t('app', 'Signup'), ['class' => 'btn btn-primary text-dark text-bold', 'name' => 'signup-button']) ?>
        </div>

        <?php ActiveForm::end(); ?>
      </div>
    </div>
  </div>
</div>