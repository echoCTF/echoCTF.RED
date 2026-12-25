<?php

use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Sets the title of the default email templates to the subject of the mail,
 * with PHP support. The variables of the titles are the ones of the template
 * ($user and $verifyLink or $resetLink).
 * Adds the `accountApproved` template, for the mail that tells the player the
 * account was approved. Its variables are $user and $verifyLink.
 * Adds the `accountRejected` template, for the mail that tells the player the
 * registration was rejected. Its variable is $user.
 * A title that was changed from its default (the name of the template) is kept.
 * They can be edited under Content, Email Templates.
 */
class m261225_100000_update_email_template_subjects extends Migration
{
  public $titles = [
    'emailChangeVerify' => 'Verify your email for <?= \Yii::$app->sys->event_name ?>',
    'emailVerify' => 'Account registration for <?= \Yii::$app->sys->event_name ?>',
    'passwordResetToken' => 'Password reset request for <?= \Yii::$app->sys->event_name ?>',
    'pendingApproval' => 'Account registration for <?= \Yii::$app->sys->event_name ?>',
  ];

  public $accountApproved = [
    'name' => 'accountApproved',
    'title' => '<?= \Yii::$app->sys->event_name ?> Account approved',
    'txt' => <<<'TXT'
Hello <?= $user->username ?>,

Your registration for <?= \Yii::$app->sys->event_name ?> has been approved.

To activate your account follow the link below:

<?= $verifyLink ?>


If you didn't request the account registration, just ignore this email.

Best regards,

<?= \Yii::$app->sys->event_name ?> team
TXT,
    'html' => <<<'HTML'
<?php use yii\helpers\Html; ?>
<div class="account-approved">
<h3>Hello <?= Html::encode($user->username) ?>,</h3>

<p>Your registration for <?= Html::encode(\Yii::$app->sys->event_name) ?> has been approved.</p>

<p>To activate your account follow the link below:</p>

<p><?= Html::a(Html::encode($verifyLink), $verifyLink) ?></p>

<p>If you didn't request the account registration, just ignore this email.</p>

<p>Best regards,<br/><?= Html::encode(\Yii::$app->sys->event_name) ?> team</p>
</div>
HTML,
  ];

  public $accountRejected = [
    'name' => 'accountRejected',
    'title' => '<?= \Yii::$app->sys->event_name ?> Account rejected',
    'txt' => <<<'TXT'
Hello <?= $user->username ?>,

Your registration for <?= \Yii::$app->sys->event_name ?> has been rejected.

If you believe this is a mistake, please get in touch with us.

Best regards,

<?= \Yii::$app->sys->event_name ?> team
TXT,
    'html' => <<<'HTML'
<?php use yii\helpers\Html; ?>
<div class="account-rejected">
<h3>Hello <?= Html::encode($user->username) ?>,</h3>

<p>Your registration for <?= Html::encode(\Yii::$app->sys->event_name) ?> has been rejected.</p>

<p>If you believe this is a mistake, please get in touch with us.</p>

<p>Best regards,<br/><?= Html::encode(\Yii::$app->sys->event_name) ?> team</p>
</div>
HTML,
  ];

  public function safeUp()
  {
    foreach ($this->titles as $name => $title) {
      $this->update(
        'email_template',
        ['title' => $title, 'updated_at' => new Expression('NOW()')],
        ['and', ['name' => $name], ['or', ['title' => $name], ['title' => ''], ['title' => null]]]
      );
    }

    foreach ([$this->accountApproved, $this->accountRejected] as $tpl) {
      if (!(new Query())->from('email_template')->where(['name' => $tpl['name']])->exists()) {
        $this->insert('email_template', $tpl + ['created_at' => new Expression('NOW()'), 'updated_at' => new Expression('NOW()')]);
      }
    }
  }

  public function safeDown()
  {
    $this->delete('email_template', ['name' => [$this->accountApproved['name'], $this->accountRejected['name']]]);
    foreach ($this->titles as $name => $title) {
      $this->update('email_template', ['title' => $name], ['name' => $name, 'title' => $title]);
    }
  }
}
