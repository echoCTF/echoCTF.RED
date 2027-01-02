<?php

use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use app\components\AuditBundle;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $merged bool|null the commands of the bundles of a pair, one after the other */
/* @var $bundleFilter string[]|null bundle => its short name, the bundles of a pair that have commands */
/* @var $tab array action, id, url and route the tab was loaded from */
/* @var $ignored string[] exact command lines of the ignore list of the target */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $commandSearch app\modules\moderation\models\AuditCommandSearch */
/* @var $commandProvider yii\data\ArrayDataProvider */
/* @var $row string|null the id of the row these programs are below, they are loaded when it is opened (audit.js) */
$row = $row ?? null;
$merged = $merged ?? false;
$bundleFilter = $bundleFilter ?? [];
// the ignore list of the target is only for admins
$isAdmin = Yii::$app->user->identity->isAdmin;
?>
<?= GridView::widget([
  'id' => 'audit-commands-grid' . ($row === null ? '' : '-' . $row),
  'dataProvider' => $commandProvider,
  'filterModel' => $row === null ? $commandSearch : null,
  'showHeader' => $row === null,
  'layout' => $row === null ? "{summary}\n{items}\n{pager}" : '{items}',
  // fixed widths for the short columns, the command takes the rest and wraps
  'tableOptions' => ['class' => 'table table-sm table-striped font-monospace' . ($row === null ? '' : ' mb-0'), 'style' => 'table-layout:fixed;width:100%'],
  'rowOptions' => function ($c) use ($evidenceRows) {
    return $evidenceRows::options($evidenceRows->command($c));
  },
  'columns' => [
    ['attribute' => 'n', 'label' => '#', 'options' => ['style' => 'width:60px']],
    [
      'attribute' => 'bundle',
      'label' => 'Bundle',
      'visible' => $merged,
      'filter' => $bundleFilter,
      'options' => ['style' => 'width:90px'],
      'value' => function ($c) {
        return substr((string)($c['bundle'] ?? ''), 0, 8);
      },
    ],
    [
      'attribute' => 'offset',
      'label' => 'Offset',
      'options' => ['style' => 'width:100px'],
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
      'options' => ['style' => 'width:80px'],
      'value' => function ($c) {
        return $c['gap'] === null ? '' : number_format($c['gap'], 3);
      },
    ],
    ['attribute' => 'uid', 'options' => ['style' => 'width:60px']],
    ['attribute' => 'pid', 'options' => ['style' => 'width:90px'], 'contentOptions' => ['style' => 'overflow-wrap:anywhere']],
    [
      'attribute' => 'ppid',
      'options' => ['style' => 'width:90px'],
      // the parents chain (bundle_version 3) on hover
      'contentOptions' => function ($c) {
        return ($c['parents'] ?? '') === '' ? [] : ['title' => $c['parents']];
      },
    ],
    ['attribute' => 'pts', 'options' => ['style' => 'width:70px']],
    ['attribute' => 'exe', 'label' => 'Exe', 'options' => ['style' => 'width:200px'], 'contentOptions' => ['style' => 'overflow-wrap:anywhere']],
    [
      'attribute' => 'cmd',
      'label' => 'Command',
      'format' => 'raw',
      'contentOptions' => ['class' => 'audit-command', 'style' => 'overflow-wrap:anywhere'],
      'filter' => Html::activeTextInput($commandSearch, 'cmd', ['class' => 'form-control'])
        . Html::activeCheckbox($commandSearch, 'hide_healthcheck', ['label' => 'Hide HEALTHCHECK', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
        . Html::activeCheckbox($commandSearch, 'hide_scripts', ['label' => 'Hide scripts', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
        . Html::activeCheckbox($commandSearch, 'hide_ignored', ['label' => 'Hide ignored', 'labelOptions' => ['class' => 'me-3'], 'uncheck' => '0', 'value' => '1'])
        . Html::activeCheckbox($commandSearch, 'hide_not_analyzed', ['label' => 'Hide not analyzed', 'uncheck' => '0', 'value' => '1']),
      'value' => function ($c) use ($tab) {
        if ($c['below'] === 0) {
          return Html::encode($c['cmd']);
        }
        return Html::button('<i class="bi bi-chevron-right"></i>', ['class' => 'btn btn-sm btn-link p-0 audit-children', 'title' => 'Show what it started',
            'data-url' => Url::to($tab['route'] + ['row' => $c['id']])])
          . ' ' . Html::encode($c['cmd']) . ' <span class="text-muted text-nowrap">(' . number_format($c['below']) . ')</span>';
      },
    ],
    [
      'class' => 'yii\grid\ActionColumn',
      'visible' => $isAdmin,
      'options' => ['style' => 'width:50px'],
      'template' => '{ignore} {ignore-children}',
      'buttons' => [
        'ignore' => function ($url, $c) use ($model, $ignored, $tab) {
          if ($model->target_id === null || $c['id'] !== $c['n']) {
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
        // its command and the ones of everything below it
        'ignore-children' => function ($url, $c) use ($model, $commandSearch, $tab) {
          $n = count(array_diff(array_unique(array_column($c['members'], 'cmd')), array_column($commandSearch->ignoreEntries, 'command'), ['']));
          if ($model->target_id === null || $c['below'] === 0 || $n === 0) {
            return '';
          }
          $title = 'Add it and everything it started to the ignore list of the target';
          return Html::beginForm(['ignore-add-children', 'id' => $model->id], 'post', ['data-pjax' => 1, 'class' => 'd-inline'])
            . Html::hiddenInput('row', $c['id'])
            . Html::hiddenInput('ns', $c['ns'])
            . Html::hiddenInput('tab_action', $tab['action'])
            . Html::hiddenInput('tab_id', $tab['id'])
            . Html::hiddenInput('return', $tab['url'])
            . Html::submitButton('<i class="bi bi-node-plus"></i>', ['class' => 'btn btn-link p-0 border-0 align-baseline', 'title' => $title, 'aria-label' => $title,
              'data-confirm' => 'Add ' . $n . ' command' . ($n === 1 ? '' : 's') . ' to the ignore list of the target, each as its own entry?'])
            . Html::endForm();
        },
      ],
    ],
  ],
]) ?>
<?php if ($row !== null && $commandProvider->totalCount > $commandSearch::PAGE_SIZE) : ?>
  <div class="text-muted">The first <?= $commandSearch::PAGE_SIZE ?> of <?= $commandProvider->totalCount ?>, use the filters to find the others.</div>
<?php endif; ?>
