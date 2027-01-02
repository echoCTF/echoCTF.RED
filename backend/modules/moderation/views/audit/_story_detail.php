<?php

use yii\helpers\Html;
use app\components\AuditBundle;

/* @var $c array a command of the story */
/* @var $fmt callable seconds to the +N.Ns text */
/* @var $start int the ns the times count from */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
?>
<?= $this->render('_typed_line', ['line' => $c]) ?>
<?php if (!empty($c['output'])) : ?>
  <?= $this->render('_output', ['line' => $c, 'start' => $start, 'outputSessions' => $outputSessions]) ?>
<?php endif; ?>
<?php if (!empty($c['repeats'])) : ?>
  <div class="text-muted small"><?= 'This line repeats ' . (int)$c['repeats'] . ' times, until ' . Html::tag('span', Html::encode($fmt($c['repeats_until'] ?? 0)), AuditBundle::utcTitle($start, $c['repeats_until'] ?? 0)) . '.' ?></div>
<?php endif; ?>
