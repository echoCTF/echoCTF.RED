<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;
use app\widgets\sleifer\autocompleteAjax\AutocompleteAjax;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;
use app\components\tabsx\TabsX;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $commands array */
/* @var $ignored string[] exact command lines of the ignore list of the target */
/* @var $traffic app\modules\activity\models\PlayerTargetTraffic|null */
/* @var $commandSearch app\modules\moderation\models\AuditCommandSearch */
/* @var $commandProvider yii\data\ArrayDataProvider */
/* @var $casts string[] */
/* @var $others string[] */
/* @var $hidden array */
/* @var $timeline string|null */
/* @var $timelineRows array|null */
/* @var $timelineSearch app\modules\moderation\models\AuditTimelineSearch */
/* @var $timelineProvider yii\data\ArrayDataProvider|null */

$this->title = 'Audit Session ' . $model->bundle;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Sessions', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->bundle;

if ($casts) {
  \app\assets\AuditAsset::register($this);
}
$badge = $model->verdict === 'LIKELY-AGENT' ? 'danger' : (strpos((string)$model->verdict, 'REVIEW') === 0 ? 'warning text-dark' : 'success');
?>
<div class="audit-view">
  <h1><?= Html::encode($this->title) ?>
    <?php if ($model->verdict !== null) : ?>
      <span class="badge bg-<?= $badge ?>"><?= Html::encode($model->verdict) ?></span>
      <span class="badge bg-secondary">score <?= (int)$model->score ?></span>
    <?php endif; ?>
  </h1>

  <p>
    Player: <?= $model->player_id === null ? '-' : ProfileLink::widget(['player_id' => $model->player_id, 'username' => $model->player->username ?? '', 'actions' => false]) ?>
    &middot; Target: <?= $model->target === null ? '-' : Html::a(Html::encode($model->target->name), ['/infrastructure/target/full-view', 'id' => $model->target_id]) ?>
    &middot; <?= Html::encode($model->started_at ?? '?') ?> to <?= Html::encode($model->ended_at ?? '?') ?>
    &middot; bundle version <?= Html::encode($model->bundle_version) ?>
    &middot; analyzed <?= Html::encode($model->analyzed_at ?? 'not yet') ?>
  </p>

  <div class="row">
    <div class="col-auto">
      <?= Html::beginForm(['review', 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
      <div class="col-auto"><?= Html::dropDownList('review_status', $model->review_status, AuditSession::REVIEW_STATUSES, ['class' => 'form-select']) ?></div>
      <div class="col-auto"><?= Html::submitButton('Save review status', ['class' => 'btn btn-primary']) ?></div>
      <?= Html::endForm() ?>
    </div>
    <div class="col-auto">
      <?= Html::beginForm(['verdict', 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
      <div class="col-auto"><?= Html::dropDownList('verdict', $model->verdict, AuditSession::VERDICTS, ['class' => 'form-select', 'prompt' => '-']) ?></div>
      <div class="col-auto"><?= Html::submitButton('Change verdict', ['class' => 'btn btn-primary']) ?></div>
      <?= Html::endForm() ?>
    </div>
    <?php if ($model->review_status !== 'deleted') : ?>
      <div class="col-auto">
        <?= Html::beginForm(['set-deleted', 'id' => $model->id], 'post', ['class' => 'mb-3']) ?>
        <?= Html::submitButton('Set deleted', ['class' => 'btn btn-outline-danger', 'data-confirm' => 'Set this session as deleted?']) ?>
        <?= Html::endForm() ?>
      </div>
    <?php endif; ?>
    <div class="col-auto">
      <?= Html::beginForm(['delete', 'id' => $model->id], 'post', ['class' => 'mb-3']) ?>
      <?= Html::hiddenInput('back', 'index') ?>
      <?= Html::submitButton('Delete from the database', ['class' => 'btn btn-danger', 'data-confirm' => 'Delete this session from the database? The bundle files are kept and it will not be imported again.']) ?>
      <?= Html::endForm() ?>
    </div>
  </div>
  <div class="row mb-3">
    <div class="col-md-6">
      <h4>Attach session to player</h4>
      <?php $form = ActiveForm::begin(['action' => ['attach-player', 'id' => $model->id], 'options' => ['class' => 'd-flex gap-2 align-items-start']]); ?>
      <?= $form->field($model, 'player_id', ['options' => ['class' => 'flex-grow-1 mb-0']])->widget(AutocompleteAjax::class, [
        'multiple' => false,
        'url' => ['/frontend/player/ajax-search'],
        'options' => ['placeholder' => 'Find player by email, username, id or profile.'],
      ])->label(false) ?>
      <?= Html::submitButton('Attach to player', ['class' => 'btn btn-primary text-nowrap']) ?>
      <?php ActiveForm::end(); ?>
    </div>
    <div class="col-md-6">
      <h4>Attach to target</h4>
      <?php $form = ActiveForm::begin(['action' => ['attach-target', 'id' => $model->id], 'options' => ['class' => 'd-flex gap-2 align-items-start']]); ?>
      <?= $form->field($model, 'target_id', ['options' => ['class' => 'flex-grow-1 mb-0']])->widget(AutocompleteAjax::class, [
        'multiple' => false,
        'url' => ['/infrastructure/target/ajax-search'],
        'options' => ['placeholder' => 'Find target by name or ip.'],
      ])->label(false) ?>
      <?= Html::submitButton('Attach to target', ['class' => 'btn btn-primary text-nowrap']) ?>
      <?php ActiveForm::end(); ?>
    </div>
  </div>

  <?= TabsX::widget([
    'position' => TabsX::POS_ABOVE,
    'align' => TabsX::ALIGN_LEFT,
    'options' => ['class' => 'mb-3'],
    'pluginOptions' => [
      'enableCache' => false,
      'cacheTimeout' => 10000
    ],
    'items' => [
      [
        'label' => 'Session story',
        'linkOptions' => ['data-url' => Url::to(['story', 'id' => $model->id])],
        'options' => ['id' => 'story-tab'],
        'active' => false,
      ],
      [
        'label' => 'Session summary',
        'linkOptions' => ['data-url' => Url::to(['summary', 'id' => $model->id])],
        'options' => ['id' => 'summary-tab'],
        'active' => false,
      ],
      [
        'label' => 'Add abuser entry',
        'linkOptions' => ['data-url' => Url::to(['abuser', 'id' => $model->id])],
        'options' => ['id' => 'abuser-tab'],
        'active' => false,
      ],
    ],
  ]) ?>

  <details class="mb-3">
  <summary>Evidence (<?= count($model->evidenceList) ?>)</summary>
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
                    <td class="text-nowrap text-muted"><?= Html::encode((string)($it['note'] ?? '')) ?></td>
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
  </details>

  <h4>Traffic
    <?php if ($model->player_id !== null && $model->target_id !== null) : ?>
      <?= Html::a('Open', ['/activity/player-target-traffic/index', 'PlayerTargetTrafficSearch' => ['player_id' => $model->player_id, 'target_id' => $model->target_id]], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
    <?php endif; ?>
  </h4>
  <?php if ($model->player_id === null || $model->target_id === null) : ?>
    <p class="text-muted">Attach a player and a target to see their traffic.</p>
  <?php elseif ($traffic === null) : ?>
    <p class="text-muted">No traffic recorded between this player and this target.</p>
  <?php else : ?>
    <?php
    $size = function ($value) {
      return Html::tag('span', Yii::$app->formatter->asShortSize($value, 2), ['title' => $value]);
    };
    ?>
    <p class="text-muted small">Totals of the player and the target, not limited to this session. Sent is player to target, received is target to player.</p>
    <table class="table table-sm table-striped w-auto">
      <thead>
        <tr>
          <th>Packets sent</th>
          <th>Packets received</th>
          <th>Bytes sent</th>
          <th>Bytes received</th>
          <th>First seen</th>
          <th>Last seen</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><?= Yii::$app->formatter->asInteger($traffic->packets_sent) ?></td>
          <td><?= Yii::$app->formatter->asInteger($traffic->packets_received) ?></td>
          <td><?= $size($traffic->bytes_sent) ?></td>
          <td><?= $size($traffic->bytes_received) ?></td>
          <td><?= Html::encode($traffic->first_seen) ?></td>
          <td><?= Html::encode($traffic->last_seen) ?></td>
        </tr>
      </tbody>
    </table>
  <?php endif; ?>

  <details class="mb-3">
  <summary>Replay (<?= count($casts) ?>) <?= Html::a('Download bundle', ['bundle', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?></summary>
  <?php if (!$casts && !$hidden) : ?>
    <p class="text-muted">Not converted yet.</p>
  <?php endif; ?>
  <?php if ($casts) : ?>
    <p class="text-muted small"><?= count($casts) ?> playable capture(s). A capture is only loaded when you press Play.</p>
    <table class="table table-sm table-striped w-auto">
      <tbody>
        <?php foreach ($casts as $cast) : ?>
          <tr>
            <td class="font-monospace"><?= Html::encode($cast) ?></td>
            <td>
              <button type="button" class="btn btn-sm btn-primary audit-play"
                data-cast="<?= Html::encode(Url::to(['artifact', 'id' => $model->id, 'name' => $cast])) ?>"
                data-title="<?= Html::encode($cast) ?>"><i class="bi bi-play-fill"></i> Play</button>
              <?= Html::a('download', ['artifact', 'id' => $model->id, 'name' => $cast], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="modal fade" id="audit-player-modal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title font-monospace" id="audit-player-title"></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div id="audit-player"></div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
  <?php if ($hidden) : ?>
    <p class="text-muted small">
      <?php
      $parts = [];
      foreach ($hidden as $kind => $n) {
        $parts[] = Html::encode($n . ' ' . $kind . ' cast' . ($n === 1 ? '' : 's'));
      }
      echo 'Not listed: ' . implode(', ', $parts) . '. Their content is in the timeline below and the bundle download.';
      ?>
    </p>
  <?php endif; ?>
  <?php if ($others) : ?>
    <p>For <code>scriptreplay</code>:
      <?php foreach ($others as $n) : ?>
        <?= Html::a(Html::encode($n), ['artifact', 'id' => $model->id, 'name' => $n], ['class' => 'me-2']) ?>
      <?php endforeach; ?>
    </p>
  <?php endif; ?>
  </details>

  <?php if (!$commands) : ?>
    <h4>Commands (0)</h4>
    <p class="text-muted">No exec records readable for this session.</p>
  <?php else : ?>
    <?php $req = Yii::$app->request; ?>
    <details class="mb-3" <?= ($commandSearch->hasFilter() || $req->get('sort') !== null || $req->get('page') !== null) ? ' open' : '' ?>>
      <summary>Commands (<?= count($commands) ?>)</summary>
      <?php if ($model->target_id !== null) : ?>
        <p class="mt-2"><?= Html::a('Repeated commands', ['repeated', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
          <span class="text-muted small">commands that run many times, to add to the ignore list of the target</span></p>
      <?php endif; ?>
      <?php Pjax::begin(['id' => 'audit-commands', 'timeout' => 10000]); ?>
      <?= GridView::widget([
        'dataProvider' => $commandProvider,
        'filterModel' => $commandSearch,
        // fixed widths for the short columns, the command takes the rest and wraps
        'tableOptions' => ['class' => 'table table-sm table-striped font-monospace', 'style' => 'table-layout:fixed;width:100%'],
        'rowOptions' => function ($c) {
          $g = $c['group'] ?? '';
          if ($g === 'PIPELINE?') {
            // a guess (no pipe data in the bundle): pink
            return ['style' => '--bs-table-bg:#ffd6e7;background-color:#ffd6e7'];
          }
          return ($g === '' || $g === 'PIPELINE') ? [] : ['class' => 'table-secondary'];
        },
        'columns' => [
          ['attribute' => 'n', 'label' => '#', 'headerOptions' => ['style' => 'width:60px']],
          [
            'attribute' => 'offset',
            'label' => 'Offset',
            'headerOptions' => ['style' => 'width:100px'],
            'value' => function ($c) {
              return '+' . number_format($c['offset'], 3);
            },
          ],
          [
            'attribute' => 'gap',
            'label' => 'Gap',
            'headerOptions' => ['style' => 'width:80px'],
            'value' => function ($c) {
              return $c['gap'] === null ? '' : number_format($c['gap'], 3);
            },
          ],
          ['attribute' => 'uid', 'headerOptions' => ['style' => 'width:60px']],
          ['attribute' => 'pid', 'headerOptions' => ['style' => 'width:90px'], 'contentOptions' => ['style' => 'overflow-wrap:anywhere']],
          ['attribute' => 'ppid', 'headerOptions' => ['style' => 'width:90px']],
          ['attribute' => 'pts', 'headerOptions' => ['style' => 'width:70px']],
          ['attribute' => 'exe', 'label' => 'Exe', 'headerOptions' => ['style' => 'width:200px'], 'contentOptions' => ['style' => 'overflow-wrap:anywhere']],
          [
            'attribute' => 'cmd',
            'label' => 'Command',
            'format' => 'raw',
            'contentOptions' => ['style' => 'overflow-wrap:anywhere'],
            'filter' => Html::activeTextInput($commandSearch, 'cmd', ['class' => 'form-control'])
              . Html::activeCheckbox($commandSearch, 'hide_healthcheck', ['label' => 'Hide HEALTHCHECK', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
              . Html::activeCheckbox($commandSearch, 'guess_pipelines', ['label' => 'Guess pipelines', 'uncheck' => '0', 'value' => '1']),
            'value' => function ($c) {
              if (($c['group'] ?? '') === '') {
                return Html::encode($c['cmd']);
              }
              $lines = '';
              foreach ($c['members'] as $m) {
                $lines .= '<div>' . Html::encode('#' . $m['n'] . ' +' . number_format($m['offset'], 3) . ' pid ' . $m['pid'] . ' ppid ' . $m['ppid'] . '  ' . $m['cmd']) . '</div>';
              }
              return '<details><summary>' . Html::encode($c['cmd']) . '</summary>' . $lines . '</details>';
            },
          ],
          [
            'class' => 'yii\grid\ActionColumn',
            'headerOptions' => ['style' => 'width:50px'],
            'template' => '{ignore}',
            'buttons' => [
              'ignore' => function ($url, $c) use ($model, $ignored) {
                if ($model->target_id === null || ($c['group'] ?? '') !== '') {
                  return '';
                }
                $is = in_array($c['cmd'], $ignored, true);
                return Html::a($is ? '<i class="bi bi-dash-circle"></i>' : '<i class="bi bi-plus-circle"></i>', ['ignore-' . ($is ? 'remove' : 'add'), 'id' => $model->id], [
                  'title' => $is ? 'Remove from the ignore list of the target' : 'Add to the ignore list of the target',
                  'aria-label' => $is ? 'Remove from the ignore list of the target' : 'Add to the ignore list of the target',
                  'data' => ['method' => 'post', 'pjax' => 0, 'params' => ['cmd' => $c['cmd']]],
                ]);
              },
            ],
          ],
        ],
      ]) ?>
      <?php Pjax::end(); ?>
    </details>
  <?php endif; ?>

  <?php if ($timelineRows !== null) : ?>
    <?php $req = Yii::$app->request; ?>
    <details class="mb-3" <?= ($timelineSearch->hasFilter() || $req->get('timeline-sort') !== null || $req->get('timeline-page') !== null) ? ' open' : '' ?>>
      <summary>Timeline (<?= count($timelineRows) ?>)</summary>
      <?php Pjax::begin(['id' => 'audit-timeline', 'timeout' => 10000]); ?>
      <?= GridView::widget([
        'dataProvider' => $timelineProvider,
        'filterModel' => $timelineSearch,
        'tableOptions' => ['class' => 'table table-sm table-striped font-monospace'],
        'columns' => [
          ['attribute' => 'n', 'label' => '#'],
          [
            'attribute' => 't',
            'label' => 'Time',
            'value' => function ($e) {
              return '+' . sprintf('%010.6f', $e['t']);
            },
          ],
          ['attribute' => 'kind', 'filter' => \app\modules\moderation\models\AuditTimelineSearch::KINDS],
          'stream',
          [
            'attribute' => 'bytes',
            'label' => 'Bytes',
            'value' => function ($e) {
              return $e['bytes'] === null ? '' : $e['bytes'];
            },
          ],
          [
            'attribute' => 'uid',
            'label' => 'User',
            'value' => function ($e) {
              return ($e['uid'] ?? null) === null ? '' : $e['uid'];
            },
          ],
          ['attribute' => 'text', 'label' => 'Event'],
        ],
      ]) ?>
      <?php Pjax::end(); ?>
    </details>
  <?php endif; ?>
  <?php if ($timeline !== null) : ?>
    <details class="mb-3">
      <summary><?= $timelineRows !== null ? 'Timeline (text)' : 'Timeline' ?></summary>
      <pre><?= Html::encode($timeline) ?></pre>
    </details>
  <?php endif; ?>
  <?php if ($model->featureData) : ?>
    <details class="mb-3">
      <summary>Analyzer features</summary>
      <pre><?= Html::encode(json_encode($model->featureData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
    </details>
  <?php endif; ?>
</div>