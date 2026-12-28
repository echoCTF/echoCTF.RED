<?php

use yii\helpers\Html;

/* @var $a array an action of summary.json */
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
    <pre class="text-muted mb-0" style="white-space:pre-wrap"><?= Html::encode(implode("\n", (array)$a['output']) . (!empty($a['more_output']) ? "\n..." : '')) ?></pre>
  <?php endif; ?>
<?php elseif ($type === 'ssh_connection') : ?>
  <?= Html::encode((int)$a['count'] . ' connection' . ((int)$a['count'] === 1 ? '' : 's')) ?>
<?php else : ?>
  <?= Html::encode((string)($a['text'] ?? '')) ?>
<?php endif; ?>
