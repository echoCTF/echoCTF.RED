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
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="audit-index">
  <h1><?= Html::encode($this->title) ?></h1>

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
      [
        'attribute' => 'username',
        'label' => 'Player',
        'format' => 'raw',
        'value' => function ($m) {
          return $m->player_id === null ? '' : ProfileLink::widget(['player_id' => $m->player_id, 'username' => $m->player->username ?? '', 'actions' => false]);
        },
      ],
      [
        'attribute' => 'target_name',
        'label' => 'Target',
        'format' => 'raw',
        'value' => function ($m) {
          return $m->target === null ? '' : Html::a(Html::encode($m->target->name), ['/infrastructure/target/view', 'id' => $m->target_id]);
        },
      ],
      'started_at',
      'ended_at',
      [
        'attribute' => 'lifetime',
        'filter' => false,
        'value' => function ($m) { return $m->lifetime; },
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
        'template' => '{view} {set-deleted} {delete}',
        'buttons' => [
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
