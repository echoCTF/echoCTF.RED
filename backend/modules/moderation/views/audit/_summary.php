<?php

use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;
use app\components\AuditBundle;
use app\modules\moderation\models\AuditSession;

/* @var $this yii\web\View */
/* @var $summary array the summary.json of ctf-audit tools/summary.py, decoded */
/* @var $checks array[] the checks of the flags, by code (AuditController::flagChecks()) */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $actionSearch app\modules\moderation\models\AuditRowSearch */
/* @var $actionProvider yii\data\ArrayDataProvider the actions, filtered */
/* @var $actionWhat string[] the values of What the actions have */
/* @var $actionUid string[] the uids the actions have */

$fmt = function ($s) {
  return '+' . number_format((float)$s, 1) . 's';
};
$time = function ($s) use ($fmt, $summary) {
  return Html::tag('span', Html::encode($fmt($s)), AuditBundle::utcTitle($summary['t0_ns'] ?? null, $s));
};
$span = function ($a) use ($time) {
  $last = $a['last_t'] ?? $a['t'];
  return $time($a['t']) . ((float)$last > (float)$a['t'] ? ' to ' . $time($last) : '');
};
$bySender = $summary['web_by_sender'] ?? [];
$flags = $summary['flags'] ?? [];
$actions = $summary['actions'] ?? [];
$lo = $summary['left_out'] ?? [];
// the summary of a pair (ctf-audit summary.py --merge) says which bundle each action is from
$bundle = empty($summary['sessions']) ? [] : [[
  'label' => 'Bundle',
  'headerOptions' => ['style' => 'width:90px'],
  'value' => function ($r) {
    return substr((string)($r['a']['src'] ?? ''), 0, 8);
  },
]];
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
          <td><?= $time($f['t'] ?? 0) ?></td>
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
  <?php Pjax::begin(['id' => 'summary-actionsPJ', 'enablePushState' => false, 'enableReplaceState' => false]); ?>
  <?= GridView::widget([
    'id' => 'summary-actions',
    'dataProvider' => $actionProvider,
    'filterModel' => $actionSearch,
    'tableOptions' => ['class' => 'table table-sm table-striped font-monospace', 'style' => 'table-layout:fixed;width:100%'],
    'rowOptions' => function ($r) use ($evidenceRows, $summary) {
      return $evidenceRows::options($evidenceRows->action($r['a'], (int)($summary['t0_ns'] ?? 0)));
    },
    'columns' => array_merge($bundle, [
      [
        'attribute' => 't',
        'label' => 'Time',
        'headerOptions' => ['style' => 'width:190px'],
        'value' => function ($r) use ($span) {
          return $span($r['a']);
        },
        'format' => 'raw',
      ],
      [
        'attribute' => 'what',
        'label' => 'What',
        'headerOptions' => ['style' => 'width:130px'],
        'filter' => $actionWhat,
        'format' => 'raw',
        'value' => function ($r) {
          return $r['what'] === 'command (terminal)' ? 'command <span class="badge bg-secondary">terminal</span>' : AuditSession::inputHtml($r['what'], $r['handler']);
        },
      ],
      [
        'attribute' => 'uid',
        'label' => 'User',
        'headerOptions' => ['style' => 'width:100px'],
        'filter' => $actionUid,
        'format' => 'raw',
        'value' => function ($r) {
          return Html::encode($r['uid']) . (($r['a']['uid_of'] ?? '') === 'input' ? ' <span class="text-muted small">input</span>' : '');
        },
      ],
      [
        'label' => 'Detail',
        'format' => 'raw',
        'contentOptions' => ['style' => 'overflow-wrap:anywhere'],
        'value' => function ($r) use ($summary, $outputSessions) {
          return $this->render('_summary_detail', ['a' => $r['a'], 'start' => (int)($summary['t0_ns'] ?? 0), 'outputSessions' => $outputSessions]);
        },
      ],
    ]),
  ]) ?>
  <?php Pjax::end(); ?>
<?php endif; ?>

<p class="text-muted small">Left out: <?= (int)($lo['healthcheck'] ?? 0) ?> healthcheck, <?= (int)($lo['docker_exec'] ?? 0) ?> docker exec, <?= (int)($lo['runc'] ?? 0) ?> runc, <?= (int)($lo['ignored'] ?? 0) ?> ignored execs.</p>
