<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;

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
?>
<div class="audit-pairs">
  <h1><?= Html::encode($this->title) ?></h1>
  <p class="text-muted">The sessions of one player on one target, merged and analyzed as one by <code>audit/import</code>.</p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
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
      ['attribute' => 'sessions', 'label' => 'Bundles', 'headerOptions' => ['style' => 'width:6em']],
      [
        'attribute' => 'score',
        'format' => 'raw',
        'value' => function ($m) {
          $n = $m->evidenceTypes;
          return $n === null ? Html::encode($m->score) : Html::tag('abbr', Html::encode($m->score), ['title' => $n . ' type' . ($n === 1 ? '' : 's') . ' of evidence']);
        },
      ],
      ['attribute' => 'verdict', 'filter' => AuditSession::VERDICTS],
      [
        'attribute' => 'review_status',
        'filter' => AuditSession::REVIEW_STATUSES,
        'value' => function ($m) {
          return AuditSession::REVIEW_STATUSES[$m->review_status] ?? $m->review_status;
        },
      ],
      [
        'attribute' => 'new_bundles',
        'label' => 'New',
        'format' => 'raw',
        'filter' => [1 => 'yes', 0 => 'no'],
        'headerOptions' => ['title' => 'Bundles added after the review status of the pair was set'],
        'value' => function ($m) {
          $n = (int)$m->new_bundles;
          return $n > 0 ? Html::tag('span', '+' . $n, ['class' => 'badge bg-info text-dark', 'title' => $n . ' bundle' . ($n === 1 ? '' : 's') . ' added after the review']) : '';
        },
      ],
      'started_at',
      'ended_at',
      'analyzed_at',
      [
        'attribute' => 'stale',
        'filter' => [0 => 'no', 1 => 'yes'],
        'value' => function ($m) {
          return $m->stale ? 'yes' : 'no';
        },
        'headerOptions' => ['title' => 'A session changed, the next audit/import merges the pair again'],
      ],
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {sessions}',
        'buttons' => [
          'view' => function ($url, $m) {
            return Html::a('<i class="bi bi-eye-fill"></i>', ['pair', 'id' => $m->id], ['title' => 'Merged sessions', 'aria-label' => 'Merged sessions']);
          },
          'sessions' => function ($url, $m) {
            return Html::a('<i class="bi bi-list-ul"></i>', ['index', 'AuditSessionSearch' => ['player_id' => $m->player_id, 'target_id' => $m->target_id, 'review_status' => '']], ['title' => 'The sessions in the audit session list', 'aria-label' => 'The sessions in the audit session list']);
          },
        ],
      ],
    ],
  ]); ?>
</div>
