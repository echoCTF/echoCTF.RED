<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $story array the JSON of ctf-audit tools/story.py, decoded */

$fmt = function ($s) {
  return '+' . number_format((float)$s, 1) . 's';
};
$lo = $story['left_out'] ?? [];
$commands = $story['commands'] ?? [];
$web = $story['web'] ?? [];
$more = $story['web_more'] ?? ['groups' => 0, 'requests' => 0];
?>
<p>
  Duration <?= Html::encode($fmt($story['duration_s'] ?? 0)) ?>
  &middot; <?= ($story['player_start_s'] ?? null) === null ? 'no player input recorded' : 'player active from ' . Html::encode($fmt($story['player_start_s'])) ?>
  &middot; <span class="text-muted">left out: <?= (int)($lo['healthcheck'] ?? 0) ?> healthcheck, <?= (int)($lo['ignored'] ?? 0) ?> ignored, <?= (int)($lo['runc'] ?? 0) ?> runc, <?= (int)($lo['before_first_command'] ?? 0) ?> execs before the first command</span>
</p>

<h5>Commands (<?= count($commands) ?>)</h5>
<?php if (!$commands) : ?>
  <p class="text-muted">No commands submitted by the player.</p>
<?php else : ?>
  <p class="text-muted small">Time from the player start. Pasted is only known on a terminal, from the bracketed paste markers. User is the uid of the programs the line started (real uid), or of its input when it started none (marked input).</p>
  <table class="table table-sm table-striped font-monospace" style="table-layout:fixed;width:100%">
    <thead>
      <tr>
        <th style="width:100px">Time</th>
        <th style="width:80px">Channel</th>
        <th style="width:80px">Input</th>
        <th style="width:90px">User</th>
        <th>Command and output</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($commands as $c) : ?>
        <tr>
          <td><?= Html::encode($fmt($c['t'] ?? 0)) ?></td>
          <td><?= Html::encode((string)($c['chan'] ?? '')) ?></td>
          <td><?= Html::encode((string)($c['input'] ?? '')) ?></td>
          <td><?= Html::encode(implode(',', (array)($c['uids'] ?? [])) ?: '-') ?><?= ($c['uid_of'] ?? '') === 'input' ? ' <span class="text-muted small">input</span>' : '' ?></td>
          <td style="overflow-wrap:anywhere">
            <div><?= Html::encode('$ ' . (string)($c['text'] ?? '')) ?></div>
            <?php if (!empty($c['output'])) : ?>
              <pre class="text-muted mb-0" style="white-space:pre-wrap"><?= Html::encode(implode("\n", (array)$c['output']) . (!empty($c['more_output']) ? "\n..." : '')) ?></pre>
            <?php endif; ?>
            <?php if (!empty($c['repeats'])) : ?>
              <div class="text-muted small"><?= Html::encode('This line repeats ' . (int)$c['repeats'] . ' times, until ' . $fmt($c['repeats_until'] ?? 0) . '.') ?></div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php if ($web) : ?>
  <h5>Web requests (<?= array_sum(array_column($web, 'count')) + (int)$more['requests'] ?>)</h5>
  <table class="table table-sm table-striped font-monospace w-auto">
    <thead>
      <tr>
        <th>Count</th>
        <th>Method</th>
        <th>Path</th>
        <th>Process</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($web as $g) : ?>
        <tr>
          <td><?= (int)($g['count'] ?? 0) ?></td>
          <td><?= Html::encode((string)($g['method'] ?? '')) ?></td>
          <td style="overflow-wrap:anywhere"><?= Html::encode((string)($g['path'] ?? '')) ?></td>
          <td><?= Html::encode((string)($g['process'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ((int)$more['groups'] > 0) : ?>
    <p class="text-muted small"><?= (int)$more['requests'] ?> more requests on <?= (int)$more['groups'] ?> more paths.</p>
  <?php endif; ?>
<?php endif; ?>
