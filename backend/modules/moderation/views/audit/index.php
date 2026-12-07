<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditSessionSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Sessions';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
?>
<div class="audit-index">
  <h1><?= Html::encode($this->title) ?></h1>

  <?php
  $filterFields = ['id', 'player_id', 'target_id', 'bundle', 'verdict', 'review_status', 'username', 'target_name', 'started_at', 'ended_at', 'min_score', 'min_casts'];
  $total = $dataProvider->getTotalCount();
  $ops = [
    'set-deleted' => 'Set deleted',
    'delete' => 'Delete from the database',
    'Set verdict' => [],
    'Set review status' => [],
  ];
  foreach (AuditSession::VERDICTS as $k => $v) {
    $ops['Set verdict']['verdict:' . $k] = $v;
  }
  foreach (AuditSession::REVIEW_STATUSES as $k => $v) {
    $ops['Set review status']['status:' . $k] = $v;
  }
  ?>
  <?= Html::beginForm(['bulk'], 'post', ['class' => 'row g-2 mb-3 align-items-center']) ?>
  <?php foreach ($filterFields as $f) : ?>
    <?= Html::hiddenInput('AuditSessionSearch[' . $f . ']', (string)$searchModel->$f) ?>
  <?php endforeach; ?>
  <div class="col-auto">Operation on the <?= (int)$total ?> session(s) matching the filters:</div>
  <div class="col-auto"><?= Html::dropDownList('op', null, $ops, ['class' => 'form-select', 'prompt' => '-']) ?></div>
  <div class="col-auto">
    <?= Html::submitButton('Apply', [
      'class' => 'btn btn-warning',
      'disabled' => $total == 0,
      'data-confirm' => 'Apply the selected operation to the ' . (int)$total . ' session(s) matching the current filters?',
    ]) ?>
  </div>
  <?= Html::endForm() ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'rowOptions' => function ($m) {
      if ($m->review_status === 'deleted') {
        return ['class' => 'table-secondary'];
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
        'format' => 'raw',
        'value' => function ($m) {
          return Html::a(Html::encode(substr($m->bundle, 0, 8)), ['view', 'id' => $m->id], ['title' => $m->bundle, 'class' => 'font-monospace']);
        },
      ],
      ['attribute' => 'bundle_version', 'label' => 'Bundle version', 'filter' => false],
      [
        'attribute' => 'username',
        'label' => 'Player',
        'format' => 'raw',
        'value' => function ($m) {
          return $m->player_id === null ? '' : ProfileLink::widget(['player_id' => $m->player_id, 'username' => $m->player->username ?? '', 'actions' => false]);
        },
      ],
      ['class' => 'app\components\columns\TargetColumn'],
      'started_at',
      'ended_at',
      [
        'attribute' => 'lifetime',
        'filter' => false,
        'format' => 'raw',
        'value' => function ($m) {
          $s = $m->lifetime;
          return $s === null ? '' : Html::tag('span', $s, ['title' => Yii::$app->formatter->asDuration($s)]);
        },
      ],
      [
        'attribute' => 'casts',
        'filter' => Html::activeTextInput($searchModel, 'min_casts', ['class' => 'form-control', 'type' => 'number', 'min' => 0, 'placeholder' => 'min']),
      ],
      [
        'attribute' => 'score',
        'filter' => Html::activeTextInput($searchModel, 'min_score', ['class' => 'form-control', 'type' => 'number', 'placeholder' => 'min']),
      ],
      [
        'attribute' => 'verdict',
        'filter' => AuditSession::VERDICTS,
      ],
      [
        'attribute' => 'review_status',
        'value' => function ($m) { return AuditSession::REVIEW_STATUSES[$m->review_status] ?? $m->review_status; },
        'filter' => AuditSession::REVIEW_STATUSES,
      ],
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {repeated} {traffic} {set-deleted} {delete}',
        'buttons' => [
          'repeated' => function ($url, $m) {
            if ($m->target_id === null) {
              return '';
            }
            return Html::a('<i class="bi bi-arrow-repeat"></i>', ['repeated', 'id' => $m->id], [
              'title' => 'Repeated commands',
              'aria-label' => 'Repeated commands',
            ]);
          },
          'traffic' => function ($url, $m) {
            if ($m->player_id === null || $m->target_id === null) {
              return '';
            }
            return Html::a('<i class="bi bi-bar-chart-fill"></i>', ['/activity/player-target-traffic/index', 'PlayerTargetTrafficSearch' => ['player_id' => $m->player_id, 'target_id' => $m->target_id]], [
              'title' => 'Traffic of the player and the target',
              'aria-label' => 'Traffic of the player and the target',
            ]);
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
</div>
