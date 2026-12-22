<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model app\models\LoginForm */

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

$this->title=Yii::$app->sys->event_name.' '.\Yii::t('app','Login');
$this->registerCss('
#login-form .has-error>label{color:#ff6b6b;font-weight:500}
#login-form .help-block-error{color:#ff6b6b;font-size:.8rem;margin:.25rem 0 0}
#login-form .help-block-error:empty{display:none}
#login-form .help-block-error:before{content:"\\26A0\\00a0"}
');
?>
<div class="site-login">
  <div class="body-content">
    <div class="row d-flex justify-content-center">
      <div class="col-lg-8">
        <div class="card bg-dark" style="border:1px solid rgba(148,193,31,.3);border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.45);overflow:hidden">
          <div class="row no-gutters">
            <div class="col-md-5" style="padding:2rem;background:linear-gradient(160deg,rgba(148,193,31,.22),rgba(148,193,31,.03))">
              <h3 style="margin-bottom:1.5rem"><?= Html::encode($this->title) ?></h3>
              <p class="text-primary" style="font-size:1.05rem"><?=\Yii::t('app','Please fill out the following fields to login:')?></p>
            </div>
            <div class="col-md-7" style="padding:1.5rem 2rem">
              <?php $form=ActiveForm::begin(['id' => 'login-form']);?>
              <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'autocomplete'=>'off'])->label(\Yii::t('app',"Username or Email")) ?>
              <?= $form->field($model, 'password')->passwordInput() ?>
              <?= $form->field($model, 'rememberMe')->checkbox() ?>

              <p class="small text-center"><?=\Yii::t('app','If you cant login, you can always request a {passwordResetLink} or a resend of the {verificationResendLink}',['passwordResetLink'=>Html::a(\Yii::t('app','password reset'), ['/site/request-password-reset']),
              'verificationResendLink'=>Html::a(\Yii::t('app','verification email'), ['/site/resend-verification-email'])])?></p>
              <div class="form-group">
                <?=Html::submitButton(\Yii::t('app','Login'), ['class' => 'btn btn-primary btn-round btn-block text-dark text-bold', 'name' => 'login-button']) ?>
              </div>
              <?php ActiveForm::end();?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
