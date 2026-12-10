<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
?>
<div class="pt-3">
<?php if ($model->evidenceList) : ?>
  <ul>
    <?php $details = $model->evidenceDetails; ?>
    <?php foreach ($model->evidenceList as $i => $line) : ?>
      <li><?= Html::encode($line) ?>
        <?php $d = $details[$i] ?? null; ?>
        <?php if (is_array($d) && !empty($d['items'])) : ?>
          <details class="mb-2">
            <summary class="text-muted">Show the <?= count($d['items']) ?><?= (int)($d['total'] ?? 0) > count($d['items']) ? ' of ' . (int)$d['total'] : '' ?> behind it<?= in_array($d['kind'] ?? '', ['pacing_cmds'], true) ? ' (as typed, tab completion and history recall are not included)' : '' ?></summary>
            <table class="table table-sm table-bordered w-auto">
              <?php foreach ($d['items'] as $it) : ?>
                <tr>
                  <td class="text-nowrap"><?= Html::encode(gmdate('H:i:s', intdiv((int)($it['t'] ?? 0), 1000000000))) ?></td>
                  <td class="text-nowrap text-muted"><?= Html::encode(trim(substr((string)($it['src'] ?? ''), 0, 8) . ' ' . (string)($it['note'] ?? ''))) ?></td>
                  <td class="text-nowrap"><?= Html::encode(implode(',', (array)($it['uids'] ?? [])) ?: '-') ?><?= in_array($it['uid_of'] ?? 'exec', ['input', 'output'], true) ? ' <span class="text-muted small">' . Html::encode($it['uid_of']) . '</span>' : '' ?></td>
                  <td><code style="white-space:pre-wrap;word-break:break-all"><?= Html::encode((string)($it['text'] ?? '')) ?></code></td>
                </tr>
              <?php endforeach; ?>
            </table>
          </details>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php else : ?>
  <p class="text-muted">No evidence lines.</p>
<?php endif; ?>
</div>
