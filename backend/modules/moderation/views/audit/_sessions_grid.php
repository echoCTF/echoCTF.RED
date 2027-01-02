<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $searchModel app\modules\moderation\models\AuditSessionSearch|null the filters of the grid, none for the sessions of a pair */
/* @var $newTab bool the links open in a new tab, the review page stays open */

$newTab = empty($newTab) ? [] : ['target' => '_blank'];
// the users that are not admins only look at the sessions
$isAdmin = Yii::$app->user->identity->isAdmin;
// the header buttons of the action column: an operation on all the sessions matching the filters
$header = null;
if ($isAdmin && $searchModel !== null) {
  $filters = [];
  foreach (['command', 'id', 'player_id', 'target_id', 'bundle', 'verdict', 'review_status', 'username', 'target_name', 'started_at', 'ended_at', 'bundle_version', 'lifetime', 'casts', 'score'] as $f) {
    $filters['AuditSessionSearch[' . $f . ']'] = (string)$searchModel->$f;
  }
  $total = (int)$dataProvider->getTotalCount();
  // a button with a menu of values, each posts the operation to bulk
  $massOp = function ($icon, $title, $op, array $values) use ($filters, $total) {
    $items = '';
    foreach ($values as $k => $v) {
      $items .= Html::tag('li', Html::a(Html::encode($v), ['bulk'], [
        'class' => 'dropdown-item',
        'data-pjax' => '0',
        'data' => [
          'method' => 'post',
          'params' => $filters + ['op' => $op . ':' . $k],
          'confirm' => $title . ' to "' . $v . '" for the ' . $total . ' currently filtered session(s)?',
        ],
      ]));
    }
    return Html::tag('span', Html::a('<i class="bi ' . $icon . '"></i>', '#', ['title' => 'Mass ' . $title, 'aria-label' => 'Mass ' . $title, 'data-bs-toggle' => 'dropdown'])
      . Html::tag('ul', $items, ['class' => 'dropdown-menu']), ['class' => 'dropdown d-inline-block']);
  };
  $header = $massOp('bi-clipboard-check-fill', 'Set review status', 'status', AuditSession::REVIEW_STATUSES)
    . ' ' . $massOp('bi-flag-fill', 'Set verdict', 'verdict', AuditSession::VERDICTS)
    . ' ' . Html::a('<i class="bi bi-arrow-repeat"></i>', ['bulk'], [
      'title' => 'Mass Re-analyze',
      'aria-label' => 'Mass Re-analyze',
      'data-pjax' => '0',
      'data' => [
        'method' => 'post',
        'params' => $filters + ['op' => 'reanalyze'],
        'confirm' => 'Re-analyze the ' . $total . ' currently filtered session(s)?',
      ],
    ])
    . ' ' . Html::a('<i class="bi bi-trash-fill"></i>', ['bulk'], [
      'title' => 'Mass Delete from the database',
      'aria-label' => 'Mass Delete from the database',
      'data-pjax' => '0',
      'data' => [
        'method' => 'post',
        'params' => $filters + ['op' => 'delete'],
        'confirm' => 'Delete the ' . $total . ' currently filtered session(s) from the database? The bundle files are kept and they will not be imported again.',
      ],
    ]);
}
?>
<?php if ($searchModel !== null) : ?>
  <div class="input-group mb-2 w-auto">
    <?= Html::activeTextInput($searchModel, 'command', ['id' => 'audit-command-search', 'class' => 'form-control flex-grow-0 w-auto', 'size' => 40, 'placeholder' => 'Command contains', 'aria-label' => 'Command contains']) ?>
    <?= Html::button('<i class="bi bi-search"></i> Search', ['id' => 'audit-command-button', 'class' => 'btn btn-primary']) ?>
  </div>
  <?php $this->registerJs("jQuery('#audit-command-button').on('click', function () { jQuery('#audit-command-grid').yiiGridView('applyFilter'); });"); ?>
<?php endif; ?>
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'filterSelector' => $searchModel === null ? null : '#audit-command-search',
    'options' => $searchModel === null ? ['class' => 'grid-view'] : ['class' => 'grid-view', 'id' => 'audit-command-grid'],
    'rowOptions' => function ($m) use ($searchModel) {
      if ($m->review_status === 'deleted') {
        // light red in the merged sessions page, which has no filters
        return ['class' => $searchModel === null ? 'table-danger' : 'table-secondary'];
      }
      if ($m->review_status === 'human') {
        return ['class' => 'table-success'];
      }
      if ($m->verdict === 'LIKELY-AGENT') {
        return ['class' => 'table-danger'];
      }
      if (strpos((string)$m->verdict, 'REVIEW') === 0) {
        return ['class' => 'table-warning'];
      }
      return [];
    },
    'columns' => [
      ['attribute' => 'id', 'headerOptions' => ['style' => 'width:70px']],
      [
        'attribute' => 'bundle',
        'headerOptions' => ['style' => 'width:7em'],
        'format' => 'raw',
        'value' => function ($m) use ($newTab) {
          return Html::a(Html::encode(substr($m->bundle, 0, 8)), ['audit/view', 'id' => $m->id], ['title' => $m->bundle, 'class' => 'font-monospace'] + $newTab);
        },
      ],
      ['attribute' => 'bundle_version', 'label' => 'ver', 'headerOptions' => ['title' => 'Bundle Version', 'style' => 'width:4em']],
      [
        'attribute' => 'username',
        'headerOptions' => ['style' => 'width:9em'],
        'label' => 'Player',
        'format' => 'raw',
        'value' => function ($m) {
          return $m->player_id === null ? '' : ProfileLink::widget(['player_id' => $m->player_id, 'username' => $m->player->username ?? '', 'actions' => false]);
        },
      ],
      [
        'class' => 'app\components\columns\TargetColumn',
        'content' => $newTab === [] ? null : function ($m) use ($newTab) {
          return $m->target === null ? '' : Html::a(Html::encode($m->target->name), ['/infrastructure/target/full-view', 'id' => $m->target_id], $newTab);
        },
      ],
      [
        'attribute' => 'lifetime',
        'headerOptions' => ['style' => 'width:7em'],
        'format' => 'raw',
        'value' => function ($m) {
          $s = $m->lifetime;
          return $s === null ? '' : Html::tag('abbr', $s, ['title' => Yii::$app->formatter->asDuration($s)]);
        },
      ],
      'casts',
      [
        'attribute' => 'score',
        'format' => 'raw',
        'value' => function ($m) {
          $n = $m->evidenceTypes;
          return $n === null ? Html::encode($m->score) : Html::tag('abbr', Html::encode($m->score), ['title' => $n . ' type' . ($n === 1 ? '' : 's') . ' of evidence']);
        },
      ],
      [
        'attribute' => 'verdict',
        'filter' => AuditSession::VERDICTS,
      ],
      [
        'attribute' => 'review_status',
        'value' => function ($m) {
          return AuditSession::REVIEW_STATUSES[$m->review_status] ?? $m->review_status;
        },
        'filter' => AuditSession::REVIEW_STATUSES,
      ],
      'started_at',
      'ended_at',

      [
        'class' => 'yii\grid\ActionColumn',
        'controller' => 'audit',
        'buttonOptions' => $newTab,
        'header' => $header,
        'template' => $isAdmin ? '{view} {repeated} {traffic} {set-deleted} {delete}' : '{view} {traffic}',
        'buttons' => [
          'repeated' => function ($url, $m) use ($newTab) {
            if ($m->target_id === null) {
              return '';
            }
            return Html::a('<i class="bi bi-arrow-repeat"></i>', ['audit/repeated', 'id' => $m->id], [
              'title' => 'Repeated commands',
              'aria-label' => 'Repeated commands',
            ] + $newTab);
          },
          'traffic' => function ($url, $m) use ($newTab) {
            if ($m->player_id === null || $m->target_id === null) {
              return '';
            }
            return Html::a('<i class="bi bi-bar-chart-fill"></i>', ['/activity/player-target-traffic/index', 'PlayerTargetTrafficSearch' => ['player_id' => $m->player_id, 'target_id' => $m->target_id]], [
              'title' => 'Traffic of the player and the target',
              'aria-label' => 'Traffic of the player and the target',
            ] + $newTab);
          },
          'set-deleted' => function ($url, $m) {
            if ($m->review_status === 'deleted') {
              return '';
            }
            return Html::a('<i class="bi bi-eye-slash-fill"></i>', $url, [
              'title' => 'Set deleted',
              'aria-label' => 'Set deleted',
              'data-method' => 'post',
              'data-confirm' => 'Set session ' . $m->bundle . ' as deleted?',
            ]);
          },
          'delete' => function ($url, $m) {
            return Html::a('<i class="bi bi-trash-fill"></i>', $url, [
              'title' => 'Delete from the database',
              'aria-label' => 'Delete from the database',
              'data-method' => 'post',
              'data-confirm' => 'Delete session ' . $m->bundle . ' from the database? The bundle files are kept and it will not be imported again.',
            ]);
          },
        ],
      ],
    ],
  ]) ?>
