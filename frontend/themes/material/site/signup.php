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

$this->registerCss('
#form-signup .has-error>label{color:#ff6b6b;font-weight:500}
#form-signup .help-block-error{color:#ff6b6b;font-size:.8rem;margin:.25rem 0 0}
#form-signup label i{pointer-events:auto}
.tooltip-inner{color:#333}
#form-signup .field-signupform-captcha{padding-top:1.5rem}
#form-signup .field-signupform-captcha .help-block-error{text-align:right}
#form-signup .help-block-error:empty{display:none}
#form-signup .help-block-error:before{content:"\\26A0\\00a0"}
');

// The material theme polls the inputs every 100ms and fires "change" on any input whose value differs
// from its value attribute. That keeps resetting the 200ms validation timer of yiiActiveForm, so errors
// are not updated until the polling stops. Keeping the value attributes in sync stops the polling events.
$this->registerJs(<<<'JS'
var f = $('#form-signup');
f.find('input').each(function () { this.setAttribute('value', this.value); });
f.on('blur', 'input', function () { this.setAttribute('value', this.value); });
JS
);

?>
<div class="site-signup">
  <div class="body-content">
    <div class="row d-flex justify-content-center">
      <?= $this->render('_referrer_card', ['referred' => $referred]); ?>
      <div class="col-lg-10">
        <div class="card bg-dark" style="border:1px solid rgba(148,193,31,.3);border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.45);overflow:hidden">
          <div class="row no-gutters">
            <div class="col-md-5" style="padding:2rem;background:linear-gradient(160deg,rgba(148,193,31,.22),rgba(148,193,31,.03))">
              <h3 style="margin-bottom:1.5rem"><?= Html::encode($this->title) ?></h3>
              <p class="text-primary" style="font-size:1.05rem"><?= \Yii::t('app', 'Please fill out the following fields to register for an <code style="color: red">{event_name}</code> account', ['event_name' => Html::encode(\Yii::$app->sys->event_name)]) ?></p>
              <p class="text-warning" style="font-size:.85rem"><?= \Yii::t('app', 'All our email communications come from the following address:') ?> <small><code class="text-warning"><?= \app\widgets\Obfuscator::widget(['email' => Html::encode(Yii::$app->sys->mail_from)]) ?></code></small></p>
            </div>
            <div class="col-md-7" style="padding:1.5rem 2rem">
              <?php $form = ActiveForm::begin(['id' => 'form-signup', 'options' => ['enctype' => 'multipart/form-data']]); ?>
              <?php if ($model->closedGrouping() !== null): ?>
              <div style="border:2px solid #ff9800;border-radius:6px;padding:.75rem 1.25rem;margin-bottom:1rem;background:rgba(255,152,0,.08)">
                <h5 class="text-warning" style="font-weight:500;margin:0"><?= \Yii::t('app', '{group} is full or expired and you will not join it after you sign up.', ['group' => Html::encode(\Yii::$app->sys->{'academic_' . $model->closedGrouping() . 'long'})]) ?></h5>
              </div>
              <?php endif; ?>
              <?php if ($model->groupingNotice()): ?>
              <div style="border:2px solid #94c11f;border-radius:6px;padding:.75rem 1.25rem 0;margin-bottom:1rem;background:rgba(148,193,31,.08)">
                <h5 class="text-primary" style="font-weight:500"><?= $model->groupingMatchedBy === 'INVITE'
                  ? \Yii::t('app', 'Your invite link will add you to {group}.', ['group' => Html::encode($model->invite()->grouping->name ?? '')])
                  : \Yii::t('app', 'Your current {matched} will add you to the {group} category.', ['matched' => ['CIDR' => 'IP', 'EMAIL' => 'email', 'USERNAME' => 'username'][$model->groupingMatchedBy], 'group' => Html::encode(\Yii::$app->sys->{'academic_' . $model->grouping . 'long'})]) ?></h5>
                <?= $form->field($model, 'groupingConfirm')->checkbox(['value' => $model->grouping, 'labelOptions' => ['style' => 'color:#fff'], 'label' => \Yii::t('app', 'I understand')]) ?>
              </div>
              <?php endif; ?>
              <?php if(Yii::$app->sys->player_require_identification === true):?>
              <?= $form->field($model, 'fullname')->textInput(['autofocus' => true])->label('Full name')  ?>

              <?= $form->field($model, 'affiliation')->textInput()->label("Affiliation")  ?>

              <?= $form->field($model, 'identificationFile')->fileInput()->hint('<small class="text-warning">Attach proof of identification (accepted formats: pdf, png, jpeg)</small>')->label('Identification', ['class' => 'btn btn-raised btn-round btn-info btn-file']) ?>
              <?php endif;?>
              <?= $form->field($model, 'username')->textInput(['autofocus' => true]) ?>

              <?= $form->field($model, 'email')->label(Html::encode($model->getAttributeLabel('email')) . ' <i class="material-icons text-primary" style="font-size:16px;vertical-align:middle;cursor:help" data-toggle="tooltip" title="' . Html::encode(\Yii::t('app', 'We will email instructions to activate your account once registered.')) . '">help_outline</i>') ?>

              <?= $form->field($model, 'password')->passwordInput() ?>

              <?php echo $form->field($model, 'captcha')->widget(\yii\captcha\Captcha::class, ['template' => '<div class="row"><div class="col-5">{image}</div><div class="col-7">{input}</div></div>', 'imageOptions' => ['title' => \Yii::t('app', 'You can click on the image to load a new captcha code.'), 'style' => 'cursor:pointer'], 'options' => ['placeholder' => 'enter captcha code', 'autocomplete' => 'off']])->label(Html::encode($model->getAttributeLabel('captcha')) . ' <i class="material-icons text-primary" style="font-size:16px;vertical-align:middle;cursor:help" data-toggle="tooltip" title="' . Html::encode(\Yii::t('app', 'You can click on the image to load a new captcha code.')) . '">help_outline</i>') ?>

              <p class="text-center"><small><?= \Yii::t('app', 'By signing up you accept the {event_name} <b><a href="/terms_and_conditions" target="_blank">Terms and Conditions</a></b> and <b><a href="/privacy_policy" target="_blank">Privacy Policy</a></b>.', ['event_name' => \Yii::$app->sys->{"event_name"}]) ?></small></p>
              <div class="form-group">
                <?= Html::submitButton(\Yii::t('app', 'Signup'), ['class' => 'btn btn-primary btn-round btn-block text-dark text-bold', 'name' => 'signup-button']) ?>
              </div>

              <?php ActiveForm::end(); ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
