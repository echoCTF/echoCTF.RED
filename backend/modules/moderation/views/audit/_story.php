<?php

use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;
use app\components\AuditBundle;
use app\modules\moderation\models\AuditSession;

/* @var $this yii\web\View */
/* @var $story array the JSON of ctf-audit tools/story.py, decoded */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $commandSearch app\modules\moderation\models\AuditRowSearch */
/* @var $commandProvider yii\data\ArrayDataProvider the commands, filtered */
/* @var $commandWhat string[] the channels the commands have */
/* @var $commandUid string[] the uids the commands have */
/* @var $commandInput string[] the input types the commands have */

$fmt = function ($s) {
  return '+' . number_format((float)$s, 1) . 's';
};
$lo = $story['left_out'] ?? [];
$commands = $story['commands'] ?? [];
$web = $story['web'] ?? [];
$more = $story['web_more'] ?? ['groups' => 0, 'requests' => 0];
// the story of a pair (ctf-audit story.py --merge) says which bundle each command is from
$bundle = empty($story['sessions']) ? [] : [[
  'label' => 'Bundle',
  'headerOptions' => ['style' => 'width:90px'],
  'value' => function ($r) {
    return substr((string)($r['c']['src'] ?? ''), 0, 8);
  },
]];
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
  <?php Pjax::begin(['id' => 'story-commandsPJ', 'enablePushState' => false, 'enableReplaceState' => false]); ?>
  <?= GridView::widget([
    'id' => 'story-commands',
    'dataProvider' => $commandProvider,
    'filterModel' => $commandSearch,
    'tableOptions' => ['class' => 'table table-sm table-striped font-monospace', 'style' => 'table-layout:fixed;width:100%'],
    'rowOptions' => function ($r) use ($evidenceRows, $story) {
      return $evidenceRows::options($evidenceRows->storyCommand($r['c'], (int)($story['base_ns'] ?? 0)));
    },
    'columns' => array_merge($bundle, [
      [
        'attribute' => 't',
        'label' => 'Time',
        'headerOptions' => ['style' => 'width:100px'],
        'contentOptions' => function ($r) use ($story) {
          return AuditBundle::utcTitle($story['base_ns'] ?? null, $r['c']['t'] ?? 0);
        },
        'value' => function ($r) use ($fmt) {
          return $fmt($r['c']['t'] ?? 0);
        },
      ],
      [
        'attribute' => 'what',
        'label' => 'Channel',
        'headerOptions' => ['style' => 'width:110px'],
        'filter' => $commandWhat,
      ],
      [
        'attribute' => 'input',
        'label' => 'Input',
        'headerOptions' => ['style' => 'width:100px'],
        'filter' => $commandInput,
        'format' => 'raw',
        'value' => function ($r) {
          return AuditSession::inputHtml($r['input'], $r['handler']);
        },
      ],
      [
        'attribute' => 'uid',
        'label' => 'User',
        'headerOptions' => ['style' => 'width:100px'],
        'filter' => $commandUid,
        'format' => 'raw',
        'value' => function ($r) {
          return Html::encode($r['uid']) . (($r['c']['uid_of'] ?? '') === 'input' ? ' <span class="text-muted small">input</span>' : '');
        },
      ],
      [
        'label' => 'Command and output',
        'format' => 'raw',
        'contentOptions' => ['style' => 'overflow-wrap:anywhere'],
        'value' => function ($r) use ($fmt, $story, $outputSessions) {
          return $this->render('_story_detail', ['c' => $r['c'], 'fmt' => $fmt, 'start' => (int)($story['base_ns'] ?? 0), 'outputSessions' => $outputSessions]);
        },
      ],
    ]),
  ]) ?>
  <?php Pjax::end(); ?>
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
