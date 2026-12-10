<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $summary array the summary.json of ctf-audit tools/summary.py, decoded */
/* @var $checks array[] the checks of the flags, by code (AuditController::flagChecks()) */

$fmt = function ($s) {
  return '+' . number_format((float)$s, 1) . 's';
};
$span = function ($a) use ($fmt) {
  $last = $a['last_t'] ?? $a['t'];
  return Html::encode($fmt($a['t']) . ((float)$last > (float)$a['t'] ? ' to ' . $fmt($last) : ''));
};
$bySender = $summary['web_by_sender'] ?? [];
$flags = $summary['flags'] ?? [];
$actions = $summary['actions'] ?? [];
$lo = $summary['left_out'] ?? [];
$senders = [];
foreach ($bySender as $who => $n) {
  $senders[] = Html::encode((int)$n . ' ' . $who);
}
?>
<p>
  Player addresses: <?= ($summary['player_ips'] ?? []) ? Html::encode(implode(', ', $summary['player_ips'])) : '<span class="text-muted">none seen</span>' ?>
  &middot; web requests: <?= $senders ? implode(', ', $senders) : '0' ?>
  &middot; commands: <?= (int)($summary['commands'] ?? 0) ?>
  &middot; flags seen: <?= count($flags) ?>
</p>

<h5>Flags (<?= count($flags) ?>)</h5>
<?php if (!$flags) : ?>
  <p class="text-muted">No flag code of the target was seen in the session.</p>
<?php else : ?>
  <table class="table table-sm table-striped font-monospace w-auto">
    <thead>
      <tr>
        <th>First seen</th>
        <th>Code</th>
        <th>Process</th>
        <th>Channel</th>
        <th>Treasure</th>
        <th>Form</th>
        <th>Claimed</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($flags as $f) : ?>
        <tr>
          <td><?= Html::encode($fmt($f['t'] ?? 0)) ?></td>
          <td><?= Html::encode((string)($f['code'] ?? '')) ?></td>
          <td><?= Html::encode((string)($f['process'] ?? '')) ?></td>
          <td><?= Html::encode((string)($f['kind'] ?? '')) ?></td>
          <?php $c = $checks[(string)($f['code'] ?? '')] ?? null; ?>
          <?php if ($c === null || $c['treasure'] === null) : ?>
            <td colspan="3" class="text-danger">not a treasure of the session target</td>
          <?php else : ?>
            <td><?= Html::encode('#' . $c['treasure']->id . ' ' . $c['treasure']->name) ?></td>
            <td class="<?= $c['form'] === $c['expected'] ? '' : 'text-danger' ?>"><?= Html::encode($c['form']) ?>
              <span class="text-muted small"><?= Html::encode($c['form'] === $c['expected'] ? '(as the target gives it)' : '(the target gives ' . $c['expected'] . ' flags)') ?></span></td>
            <td><?= $c['claimed'] === null ? 'no' : Html::encode('yes, ' . $c['claimed']) ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<h5>Actions (<?= count($actions) ?>)</h5>
<p class="text-muted small">Time from the first record of the session. User is the uid (real uid) of the programs a command or line started, or of the input of a line that started none (marked input).</p>
<?php if ($actions) : ?>
  <table class="table table-sm table-striped font-monospace" style="table-layout:fixed;width:100%">
    <thead>
      <tr>
        <th style="width:190px">Time</th>
        <th style="width:110px">What</th>
        <th style="width:90px">User</th>
        <th>Detail</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($actions as $a) : ?>
        <tr>
          <td><?= $span($a) ?></td>
          <?php $uids = implode(',', (array)($a['uids'] ?? [])); ?>
          <?php if (($a['type'] ?? '') === 'web') : ?>
            <td>web</td>
            <td>-</td>
            <td style="overflow-wrap:anywhere">
              <?= Html::encode((int)$a['count'] . 'x ' . $a['method'] . ' ' . $a['path']) ?>
              <?php if ((int)($a['distinct_paths'] ?? 1) > 1) : ?>
                <span class="text-muted"><?= Html::encode('and ' . ((int)$a['distinct_paths'] - 1) . ' more paths') ?></span>
              <?php endif; ?>
              <?= !empty($a['upload']) ? '<span class="badge bg-warning text-dark">upload</span>' : '' ?>
              <div class="text-muted small"><?= Html::encode($a['sender'] . ($a['ip'] ? ' ' . $a['ip'] : '') . ' · ' . ($a['ua'] !== '' ? $a['ua'] : 'no User-Agent') . ' · ' . $a['process']) ?></div>
            </td>
          <?php elseif (($a['type'] ?? '') === 'command') : ?>
            <td>command<?= !empty($a['terminal']) ? ' <span class="badge bg-secondary">terminal</span>' : '' ?></td>
            <td><?= Html::encode($uids !== '' ? $uids : '-') ?></td>
            <td style="overflow-wrap:anywhere">
              <?= Html::encode(((int)$a['count'] > 1 ? (int)$a['count'] . 'x ' : '') . $a['text']) ?>
              <?php if (!empty($a['chain'])) : ?>
                <div class="text-muted small"><?= Html::encode(implode(' > ', (array)$a['chain'])) ?></div>
              <?php endif; ?>
            </td>
          <?php elseif (($a['type'] ?? '') === 'line') : ?>
            <td><?= Html::encode((string)$a['chan']) ?></td>
            <td><?= Html::encode($uids !== '' ? $uids : '-') ?><?= ($a['uid_of'] ?? '') === 'input' ? ' <span class="text-muted small">input</span>' : '' ?></td>
            <td style="overflow-wrap:anywhere">
              <div><?= Html::encode('$ ' . $a['text']) ?></div>
              <?php if (!empty($a['output'])) : ?>
                <pre class="text-muted mb-0" style="white-space:pre-wrap"><?= Html::encode(implode("\n", (array)$a['output']) . (!empty($a['more_output']) ? "\n..." : '')) ?></pre>
              <?php endif; ?>
            </td>
          <?php elseif (($a['type'] ?? '') === 'ssh_connection') : ?>
            <td>ssh</td>
            <td>-</td>
            <td><?= Html::encode((int)$a['count'] . ' connection' . ((int)$a['count'] === 1 ? '' : 's')) ?></td>
          <?php else : ?>
            <td>ssh login</td>
            <td><?= Html::encode($uids !== '' ? $uids : '-') ?></td>
            <td style="overflow-wrap:anywhere"><?= Html::encode((string)($a['text'] ?? '')) ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<p class="text-muted small">Left out: <?= (int)($lo['healthcheck'] ?? 0) ?> healthcheck, <?= (int)($lo['docker_exec'] ?? 0) ?> docker exec, <?= (int)($lo['runc'] ?? 0) ?> runc, <?= (int)($lo['ignored'] ?? 0) ?> ignored execs.</p>
