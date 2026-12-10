<?php

use yii\helpers\Html;

/* @var $c array a command of the story */
/* @var $fmt callable seconds to the +N.Ns text */
?>
<div><?= Html::encode('$ ' . (string)($c['text'] ?? '')) ?></div>
<?php if (!empty($c['output'])) : ?>
  <pre class="text-muted mb-0" style="white-space:pre-wrap"><?= Html::encode(implode("\n", (array)$c['output']) . (!empty($c['more_output']) ? "\n..." : '')) ?></pre>
<?php endif; ?>
<?php if (!empty($c['repeats'])) : ?>
  <div class="text-muted small"><?= Html::encode('This line repeats ' . (int)$c['repeats'] . ' times, until ' . $fmt($c['repeats_until'] ?? 0) . '.') ?></div>
<?php endif; ?>
