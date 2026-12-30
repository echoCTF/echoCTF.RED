<?php

use yii\helpers\Html;

/* @var $a array an action of summary.json */
/* @var $start int the ns the times count from */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
$type = $a['type'] ?? '';
?>
<?php if ($type === 'web') : ?>
  <?= Html::encode((int)$a['count'] . 'x ' . $a['method'] . ' ' . $a['path']) ?>
  <?php if ((int)($a['distinct_paths'] ?? 1) > 1) : ?>
    <span class="text-muted"><?= Html::encode('and ' . ((int)$a['distinct_paths'] - 1) . ' more paths') ?></span>
  <?php endif; ?>
  <?= !empty($a['upload']) ? '<span class="badge bg-warning text-dark">upload</span>' : '' ?>
  <div class="text-muted small"><?= Html::encode($a['sender'] . ($a['ip'] ? ' ' . $a['ip'] : '') . ' · ' . ($a['ua'] !== '' ? $a['ua'] : 'no User-Agent') . ' · ' . $a['process']) ?></div>
<?php elseif ($type === 'command') : ?>
  <?= Html::encode(((int)$a['count'] > 1 ? (int)$a['count'] . 'x ' : '') . $a['text']) ?>
  <?php if (!empty($a['chain'])) : ?>
    <div class="text-muted small"><?= Html::encode(implode(' > ', (array)$a['chain'])) ?></div>
  <?php endif; ?>
<?php elseif ($type === 'line') : ?>
  <?= $this->render('_typed_line', ['line' => $a]) ?>
  <?php if (!empty($a['output'])) : ?>
    <?= $this->render('_output', ['line' => $a, 'start' => $start, 'outputSessions' => $outputSessions]) ?>
  <?php endif; ?>
<?php elseif ($type === 'ssh_connection') : ?>
  <?= Html::encode((int)$a['count'] . ' connection' . ((int)$a['count'] === 1 ? '' : 's')) ?>
<?php else : ?>
  <?= Html::encode((string)($a['text'] ?? '')) ?>
<?php endif; ?>
