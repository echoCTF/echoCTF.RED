<?php

use yii\db\Expression;
use yii\db\Migration;

/**
 * Loads the email templates of the inactivity suspension that the
 * `player/suspend-inactive` command sends: `inactivityWarning` when the account
 * is about to be suspended and `inactivitySuspended` when it was suspended. The
 * title is the subject. The variables of `inactivityWarning` are $player (the
 * username), $lastActive, $suspendAt and $days (days left, at least 0). The
 * variables of `inactivitySuspended` are $player and $lastActive. They can be
 * edited under Content, Email Templates.
 */
class m261217_090100_load_inactivity_email_templates extends Migration
{
  /**
   * @return array the templates
   */
  protected function templates()
  {
    return [
      [
        'name' => 'inactivityWarning',
        'title' => 'Your <?= \Yii::$app->sys->event_name ?> account will be suspended for inactivity',
        'txt' => <<<'TXT'
<?php use yii\helpers\Html; ?>
Hi <?= $player ?>,

Your account has had no activity since <?= $lastActive ?>.

It will be suspended on <?= $suspendAt ?> (in <?= $days ?> days) unless you log in, connect to the VPN or play before then.

<?= \Yii::$app->sys->event_name ?> team
TXT,
        'html' => <<<'HTML'
<?php use yii\helpers\Html; ?>
<div class="inactivity">
<p>Hi <?= Html::encode($player) ?>,</p>
<p>Your account has had no activity since <b><?= Html::encode($lastActive) ?></b>.</p>
<p>It will be suspended on <b><?= Html::encode($suspendAt) ?></b> (in <?= (int) $days ?> days) unless you log in, connect to the VPN or play before then.</p>
<p><?= Html::encode(\Yii::$app->sys->event_name) ?> team</p>
</div>
HTML,
      ],
      [
        'name' => 'inactivitySuspended',
        'title' => 'Your <?= \Yii::$app->sys->event_name ?> account was suspended for inactivity',
        'txt' => <<<'TXT'
<?php use yii\helpers\Html; ?>
Hi <?= $player ?>,

Your account was suspended because it had no activity since <?= $lastActive ?>.

Please contact our support team to have it activated again.

<?= \Yii::$app->sys->event_name ?> team
TXT,
        'html' => <<<'HTML'
<?php use yii\helpers\Html; ?>
<div class="inactivity">
<p>Hi <?= Html::encode($player) ?>,</p>
<p>Your account was suspended because it had no activity since <b><?= Html::encode($lastActive) ?></b>.</p>
<p>Please contact our support team to have it activated again.</p>
<p><?= Html::encode(\Yii::$app->sys->event_name) ?> team</p>
</div>
HTML,
      ],
    ];
  }

  public function safeUp()
  {
    foreach ($this->templates() as $tpl) {
      if ((new \yii\db\Query())->from('email_template')->where(['name' => $tpl['name']])->exists()) {
        continue;
      }
      $this->insert('email_template', $tpl + ['created_at' => new Expression('NOW()'), 'updated_at' => new Expression('NOW()')]);
    }
  }

  public function safeDown()
  {
    foreach ($this->templates() as $tpl) {
      $this->delete('email_template', ['name' => $tpl['name']]);
    }
  }
}
