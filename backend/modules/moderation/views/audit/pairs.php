<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditPairSearch;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditPairSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Merged Sessions';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['pairs']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Merged Sessions Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/pairs.md'), 'gfm');
yii\bootstrap5\Modal::end();

// the header buttons of the action column: an operation on all the pairs matching the filters
$filters = [];
foreach (['command', 'id', 'player_id', 'target_id', 'username', 'target_name', 'sessions', 'score', 'verdict', 'evidence_types', 'review_status', 'started_at', 'ended_at', 'analyzed_at', 'lifetime'] as $f) {
  $filters['AuditPairSearch[' . $f . ']'] = (string)$searchModel->$f;
}
$total = (int)$dataProvider->getTotalCount();
// a button with a menu of values, each posts the operation to bulk-pairs
$opMenu = function ($icon, $title, $op, array $values, array $params, $what) {
  $items = '';
  foreach ($values as $k => $v) {
    $items .= Html::tag('li', Html::a(Html::encode($v), ['bulk-pairs'], [
      'class' => 'dropdown-item',
      'data-pjax' => '0',
      'data' => [
        'method' => 'post',
        'params' => $params + ['op' => $op . ':' . $k],
        'confirm' => $title . ' to "' . $v . '" for ' . $what . '?',
      ],
    ]));
  }
  return Html::tag('span', Html::a('<i class="bi ' . $icon . '"></i>', '#', ['title' => $title, 'aria-label' => $title, 'data-bs-toggle' => 'dropdown'])
    . Html::tag('ul', $items, ['class' => 'dropdown-menu']), ['class' => 'dropdown d-inline-block']);
};
$massOp = function ($icon, $title, $op, array $values) use ($opMenu, $filters, $total) {
  return $opMenu($icon, $title, $op, $values, $filters, 'the ' . $total . ' currently filtered merged session(s)');
};
$massDelete = function ($icon, $title, $op, $confirm) use ($filters, $total) {
  return Html::a('<i class="bi ' . $icon . '"></i>', ['bulk-pairs'], [
    'title' => 'Mass ' . $title,
    'aria-label' => 'Mass ' . $title,
    'data-pjax' => '0',
    'data' => [
      'method' => 'post',
      'params' => $filters + ['op' => $op],
      'confirm' => 'Delete the ' . $total . ' currently filtered merged session(s) from the database' . $confirm,
    ],
  ]);
};
?>
<div class="audit-pairs">
  <h1><?= Html::encode($this->title) ?></h1>
  <p class="text-muted">The sessions of one player on one target, merged and analyzed as one by <code>audit/import</code>.</p>
  <p><?= Html::a('<i class="bi bi-play-fill"></i> Start review', ['audit-review/next'], ['class' => 'btn btn-primary']) ?></p>

  <div class="input-group mb-2 w-auto">
    <?= Html::activeTextInput($searchModel, 'command', ['id' => 'audit-command-search', 'class' => 'form-control flex-grow-0 w-auto', 'size' => 40, 'placeholder' => 'Command contains', 'aria-label' => 'Command contains']) ?>
    <?= Html::button('<i class="bi bi-search"></i> Search', ['id' => 'audit-command-button', 'class' => 'btn btn-primary']) ?>
  </div>
  <?php $this->registerJs("jQuery('#audit-command-button').on('click', function () { jQuery('#audit-command-grid').yiiGridView('applyFilter'); });"); ?>
  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'filterSelector' => '#audit-command-search',
    'options' => ['class' => 'grid-view', 'id' => 'audit-command-grid'],
    'rowOptions' => function ($m) {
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
        'attribute' => 'username',
        'headerOptions' => ['style' => 'width:9em'],
        'label' => 'Player',
        'format' => 'raw',
        'value' => function ($m) {
          return ProfileLink::widget(['player_id' => $m->player_id, 'username' => $m->player->username ?? '', 'actions' => false]);
        },
      ],
      ['class' => 'app\components\columns\TargetColumn'],
      [
        'attribute' => 'score',
        'format' => 'raw',
        'value' => function ($m) {
          $n = $m->evidenceTypes;
          return $n === null ? Html::encode($m->score) : Html::tag('abbr', Html::encode($m->score), ['title' => $n . ' type' . ($n === 1 ? '' : 's') . ' of evidence']);
        },
      ],
      ['attribute' => 'verdict', 'filter' => [AuditPairSearch::NOT_OK => 'Not OK'] + AuditSession::VERDICTS],
      'evidence_types',
      ['attribute' => 'sessions', 'label' => 'Bundles', 'headerOptions' => ['style' => 'width:6em']],
      [
        'attribute' => 'lifetime',
        'headerOptions' => ['style' => 'width:7em'],
        'format' => 'raw',
        'value' => function ($m) {
          $s = $m->lifetime;
          return $s === null ? '' : Html::tag('abbr', (int)$s, ['title' => Yii::$app->formatter->asDuration((int)$s)]);
        },
      ],
      [
        'attribute' => 'review_status',
        'filter' => AuditSession::REVIEW_STATUSES,
        'value' => function ($m) {
          return AuditSession::REVIEW_STATUSES[$m->review_status] ?? $m->review_status;
        },
      ],
      'started_at',
      'ended_at',
      'analyzed_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {sessions} {status} {verdict} {delete} {delete-sessions}',
        'header' => $massOp('bi-clipboard-check-fill', 'Set review status', 'status', AuditSession::REVIEW_STATUSES)
          . ' ' . $massOp('bi-flag-fill', 'Set verdict', 'verdict', AuditSession::VERDICTS)
          . ' ' . $massDelete('bi-trash-fill', 'Delete from the database', 'delete', '?')
          . ' ' . $massDelete('bi-trash3-fill', 'Delete from the database including sessions', 'delete-sessions', ', including all their sessions? The bundle files are kept and they will not be imported again.'),
        'buttons' => [
          'view' => function ($url, $m) {
            return Html::a('<i class="bi bi-eye-fill"></i>', ['pair', 'id' => $m->id], ['title' => 'Merged sessions', 'aria-label' => 'Merged sessions']);
          },
          'sessions' => function ($url, $m) {
            return Html::a('<i class="bi bi-list-ul"></i>', ['index', 'AuditSessionSearch' => ['player_id' => $m->player_id, 'target_id' => $m->target_id, 'review_status' => '']], ['title' => 'The sessions in the audit session list', 'aria-label' => 'The sessions in the audit session list']);
          },
          'status' => function ($url, $m) use ($opMenu) {
            return $opMenu('bi-clipboard-check-fill', 'Set review status', 'status', AuditSession::REVIEW_STATUSES, ['row' => $m->id], 'merged session ' . $m->id);
          },
          'verdict' => function ($url, $m) use ($opMenu) {
            return $opMenu('bi-flag-fill', 'Set verdict', 'verdict', AuditSession::VERDICTS, ['row' => $m->id], 'merged session ' . $m->id);
          },
          'delete' => function ($url, $m) {
            return Html::a('<i class="bi bi-trash-fill"></i>', ['delete-pair', 'id' => $m->id], [
              'title' => 'Delete from the database',
              'aria-label' => 'Delete from the database',
              'data-method' => 'post',
              'data-confirm' => 'Delete merged session ' . $m->id . ' from the database?',
            ]);
          },
          'delete-sessions' => function ($url, $m) {
            return Html::a('<i class="bi bi-trash3-fill"></i>', ['delete-pair', 'id' => $m->id], [
              'title' => 'Delete from the database including sessions',
              'aria-label' => 'Delete from the database including sessions',
              'data' => [
                'method' => 'post',
                'params' => ['sessions' => 1],
                'confirm' => 'Delete merged session ' . $m->id . ' and all its sessions from the database? The bundle files are kept and they will not be imported again.',
              ],
            ]);
          },
        ],
      ],
    ],
  ]); ?>
</div>
