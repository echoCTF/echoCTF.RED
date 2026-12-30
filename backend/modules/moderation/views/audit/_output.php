<?php

use app\components\AuditBundle;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $line array a command of the story or a line of the summary, with output */
/* @var $start int the ns the times count from */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
$id = isset($line['src']) ? $outputSessions[$line['src']] ?? null : (array_values($outputSessions)[0] ?? null);
$more = !empty($line['more_output']);
?>
<pre class="text-muted mb-0" style="white-space:pre-wrap"><?= Html::encode(implode("\n", (array)$line['output']) . ($more && $id === null ? "\n..." : '')) ?></pre>
<?php if ($more && $id !== null) : ?>
  <button type="button" class="btn btn-sm btn-link p-0 audit-output" title="Show all the output"
    data-url="<?= Html::encode(Url::to(['output', 'id' => $id, 'chan' => $line['chan'] ?? '', 't' => $start + (int)round((float)($line['t'] ?? 0) * AuditBundle::NS)])) ?>">...</button>
<?php endif; ?>
