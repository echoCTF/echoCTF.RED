<?php

use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;
use app\components\AuditBundle;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $merged bool|null the commands of the bundles of a pair, one after the other */
/* @var $bundleFilter string[]|null bundle => its short name, the bundles of a pair that have commands */
/* @var $notice string|null an error of the ignore buttons */
/* @var $tab array action, id and url the tab was loaded from, for the ignore buttons */
/* @var $commands array */
/* @var $ignored string[] exact command lines of the ignore list of the target */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $commandSearch app\modules\moderation\models\AuditCommandSearch */
/* @var $commandProvider yii\data\ArrayDataProvider */
?>
<?php
$merged = $merged ?? false;
$bundleFilter = $bundleFilter ?? [];
// the ignore list of the target is only for admins
$isAdmin = Yii::$app->user->identity->isAdmin;
?>
<div class="pt-3">
<?php if (!$commands) : ?>
  <h5>Commands (0)</h5>
  <p class="text-muted">No exec records readable for this session.</p>
<?php else : ?>
  <h5>Commands (<?= count($commands) ?>)</h5>
    <?php if ($isAdmin && !$merged && $model->target_id !== null) : ?>
      <p class="mt-2"><?= Html::a('Repeated commands', ['repeated', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
        <span class="text-muted small">commands that run many times, to add to the ignore list of the target</span></p>
    <?php endif; ?>
    <?php Pjax::begin(['id' => 'audit-commands', 'timeout' => 10000, 'enablePushState' => false, 'enableReplaceState' => false]); ?>
    <?php if (!empty($notice)) : ?>
      <div class="alert alert-danger"><?= Html::encode($notice) ?></div>
    <?php endif; ?>
    <?= GridView::widget([
      'id' => 'audit-commands-grid',
      'dataProvider' => $commandProvider,
      'filterModel' => $commandSearch,
      // fixed widths for the short columns, the command takes the rest and wraps
      'tableOptions' => ['class' => 'table table-sm table-striped font-monospace', 'style' => 'table-layout:fixed;width:100%'],
      'rowOptions' => function ($c) use ($evidenceRows) {
        if ($options = $evidenceRows::options($evidenceRows->command($c))) {
          return $options;
        }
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
          'attribute' => 'bundle',
          'label' => 'Bundle',
          'visible' => $merged,
          'filter' => $bundleFilter,
          'headerOptions' => ['style' => 'width:90px'],
          'value' => function ($c) {
            return substr((string)($c['bundle'] ?? ''), 0, 8);
          },
        ],
        [
          'attribute' => 'offset',
          'label' => 'Offset',
          'headerOptions' => ['style' => 'width:100px'],
          'contentOptions' => function ($c) {
            return AuditBundle::utcTitle($c['start'], $c['offset']);
          },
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
        [
          'attribute' => 'ppid',
          'headerOptions' => ['style' => 'width:90px'],
          // the parents chain (bundle_version 3) on hover
          'contentOptions' => function ($c) {
            return ($c['parents'] ?? '') === '' ? [] : ['title' => $c['parents']];
          },
        ],
        ['attribute' => 'pts', 'headerOptions' => ['style' => 'width:70px']],
        ['attribute' => 'exe', 'label' => 'Exe', 'headerOptions' => ['style' => 'width:200px'], 'contentOptions' => ['style' => 'overflow-wrap:anywhere']],
        [
          'attribute' => 'cmd',
          'label' => 'Command',
          'format' => 'raw',
          'contentOptions' => ['style' => 'overflow-wrap:anywhere'],
          'filter' => Html::activeTextInput($commandSearch, 'cmd', ['class' => 'form-control'])
            . Html::activeCheckbox($commandSearch, 'hide_healthcheck', ['label' => 'Hide HEALTHCHECK', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
            . Html::activeCheckbox($commandSearch, 'hide_scripts', ['label' => 'Hide scripts', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
            . Html::activeCheckbox($commandSearch, 'hide_ignored', ['label' => 'Hide ignored', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
            . Html::activeCheckbox($commandSearch, 'hide_not_analyzed', ['label' => 'Hide not analyzed', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
            . Html::activeCheckbox($commandSearch, 'guess_pipelines', ['label' => 'Guess pipelines', 'uncheck' => '0', 'value' => '1']),
          'value' => function ($c) use ($commandSearch) {
            if (($c['group'] ?? '') === '') {
              return Html::encode($c['cmd']);
            }
            $lines = '';
            // a script can have thousands
            foreach (array_slice($c['members'], 0, $commandSearch::PAGE_SIZE) as $m) {
              $lines .= Html::tag('div', Html::encode('#' . $m['n'] . ' +' . number_format($m['offset'], 3) . ' pid ' . $m['pid'] . ' ppid ' . $m['ppid'] . '  ' . $m['cmd']), AuditBundle::utcTitle($m['start'], $m['offset']));
            }
            if (count($c['members']) > $commandSearch::PAGE_SIZE) {
              $lines .= '<div class="text-muted">The first ' . $commandSearch::PAGE_SIZE . ' of ' . count($c['members']) . ', use the filters to find the others.</div>';
            }
            return '<details><summary>' . Html::encode($c['cmd']) . '</summary>' . $lines . '</details>';
          },
        ],
        [
          'class' => 'yii\grid\ActionColumn',
          'visible' => $isAdmin,
          'headerOptions' => ['style' => 'width:50px'],
          'template' => '{ignore}',
          'buttons' => [
            'ignore' => function ($url, $c) use ($model, $ignored, $tab) {
              if ($model->target_id === null || ($c['group'] ?? '') !== '') {
                return '';
              }
              $is = in_array($c['cmd'], $ignored, true);
              // posted by pjax, the tab comes back with its filter, sort and page (the return url)
              $title = $is ? 'Remove from the ignore list of the target' : 'Add to the ignore list of the target';
              return Html::beginForm(['ignore-' . ($is ? 'remove' : 'add'), 'id' => $model->id], 'post', ['data-pjax' => 1, 'class' => 'd-inline'])
                . Html::hiddenInput('cmd', $c['cmd'])
                . Html::hiddenInput('exe', $c['exe'] ?? '')
                . Html::hiddenInput('uid', $c['uid'] ?? '')
                . Html::hiddenInput('tab_action', $tab['action'])
                . Html::hiddenInput('tab_id', $tab['id'])
                . Html::hiddenInput('return', $tab['url'])
                . Html::submitButton($is ? '<i class="bi bi-dash-circle"></i>' : '<i class="bi bi-plus-circle"></i>', ['class' => 'btn btn-link p-0 border-0 align-baseline', 'title' => $title, 'aria-label' => $title])
                . Html::endForm();
            },
          ],
        ],
      ],
    ]) ?>
    <?php Pjax::end(); ?>
<?php endif; ?>
</div>
