<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $searchModel app\modules\moderation\models\AuditSessionSearch|null the filters of the grid, none for the sessions of a pair */
?>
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
        'headerOptions' => ['style' => 'width:7em'],
        'format' => 'raw',
        'value' => function ($m) {
          return Html::a(Html::encode(substr($m->bundle, 0, 8)), ['view', 'id' => $m->id], ['title' => $m->bundle, 'class' => 'font-monospace']);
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
      ['class' => 'app\components\columns\TargetColumn'],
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
