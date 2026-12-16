<?php

use yii\db\Expression;
use yii\db\Migration;

/**
 * Loads the email templates of the grouping limit notices that
 * GroupingLimitNotifier sends when a grouping reaches 90% of its limit and when
 * it is full. The title is the subject. The variables of the templates are
 * $grouping, $groupName, $used, $max, $percent, $product (name or null),
 * $endsAt (or null), $strict and $limit (the grouping_limit row).
 * They can be edited under Content, Email Templates.
 */
class m261216_150000_load_grouping_limit_email_templates extends Migration
{
  /**
   * @return array the templates
   */
  protected function templates()
  {
    $htmlTail = <<<'HTML'
<?php if ($product): ?><p>Product: <?= Html::encode($product) ?></p><?php endif; ?>
<?php if ($endsAt): ?><p>The limit ends at <?= Html::encode($endsAt) ?>.</p><?php endif; ?>
<p><?= $strict ? 'New signups of this group are refused.' : 'New signups of this group are put in group 0.' ?></p>
<p><?= Html::encode(\Yii::$app->sys->event_name) ?> team</p>
</div>
HTML;
    $txtTail = <<<'TXT'
<?= $product ? 'Product: ' . $product . "\n" : '' ?>
<?= $endsAt ? 'The limit ends at ' . $endsAt . ".\n" : '' ?>
<?= $strict ? 'New signups of this group are refused.' : 'New signups of this group are put in group 0.' ?>


<?= \Yii::$app->sys->event_name ?> team
TXT;
    return [
      [
        'name' => 'groupLimitWarning',
        'title' => 'Grouping <?= $grouping ?> (<?= $groupName ?>) reached <?= $percent ?>% of its player limit',
        'txt' => "<?php use yii\\helpers\\Html; ?>\nGrouping <?= \$grouping ?> (<?= \$groupName ?>) has <?= \$used ?> of <?= \$max ?> players (<?= \$percent ?>%).\n" . str_replace('New signups of this group are', 'When the group is full new signups will be', $txtTail),
        'html' => "<?php use yii\\helpers\\Html; ?>\n<div class=\"group-limit\">\n<p>Grouping <b><?= \$grouping ?></b> (<?= Html::encode(\$groupName) ?>) has <?= \$used ?> of <?= \$max ?> players (<?= \$percent ?>%).</p>\n" . str_replace('New signups of this group are', 'When the group is full new signups will be', $htmlTail),
      ],
      [
        'name' => 'groupLimitFull',
        'title' => 'Grouping <?= $grouping ?> (<?= $groupName ?>) is full',
        'txt' => "<?php use yii\\helpers\\Html; ?>\nGrouping <?= \$grouping ?> (<?= \$groupName ?>) is full, it has <?= \$used ?> of <?= \$max ?> players (<?= \$percent ?>%).\n" . $txtTail,
        'html' => "<?php use yii\\helpers\\Html; ?>\n<div class=\"group-limit\">\n<p>Grouping <b><?= \$grouping ?></b> (<?= Html::encode(\$groupName) ?>) is full, it has <?= \$used ?> of <?= \$max ?> players (<?= \$percent ?>%).</p>\n" . $htmlTail,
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
