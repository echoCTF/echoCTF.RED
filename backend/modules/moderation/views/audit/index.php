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
      if ($m->review_status === 'human') {
        return ['class' => 'table-success'];
      }
      if ($m->verdict === 'LIKELY-AGENT') {
        return ['class' => 'table-danger'];
      }
      if ($m->verdict === 'REVIEW') {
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
          return Html::a(Html::encode($m->bundle), ['view', 'id' => $m->id]);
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
        'attribute' => 'score',
        'filter' => Html::activeTextInput($searchModel, 'min_score', ['class' => 'form-control', 'type' => 'number', 'placeholder' => 'min']),
      ],
      [
        'attribute' => 'verdict',
        'filter' => ['OK' => 'OK', 'REVIEW' => 'REVIEW', 'LIKELY-AGENT' => 'LIKELY-AGENT'],
      ],
      [
        'attribute' => 'review_status',
        'value' => function ($m) { return AuditSession::REVIEW_STATUSES[$m->review_status] ?? $m->review_status; },
        'filter' => AuditSession::REVIEW_STATUSES,
      ],
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view}',
      ],
    ],
  ]) ?>
</div>
