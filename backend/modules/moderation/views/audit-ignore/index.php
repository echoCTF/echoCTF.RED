<?php

use yii\helpers\Html;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditTargetIgnoreSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Ignore List';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Ignore List Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-ignore-index">
  <h1><?= Html::encode($this->title) ?></h1>
  <p>
    Command lines left out of the analysis of the sessions of a target. Used by <code>audit/import</code>,
    imported sessions change when they are imported again with <code>--force=1</code>.
  </p>
  <p>
    <?= Html::a('Add an entry', ['create'], ['class' => 'btn btn-success']) ?>
  </p>
  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      [
        'attribute' => 'target_name',
        'label' => 'Target',
        'format' => 'raw',
        'value' => function ($m) {
          return $m->target_id === null ? 'All targets' : ($m->target === null ? Html::encode($m->target_id) : Html::a(Html::encode($m->target->name), ['/infrastructure/target/full-view', 'id' => $m->target_id]));
        },
      ],
      [
        'attribute' => 'command',
        'format' => 'raw',
        'value' => function ($m) { return Html::tag('code', Html::encode($m->command)); },
      ],
      'description',
      [
        'attribute' => 'exe',
        'format' => 'raw',
        'value' => function ($m) { return $m->exe === null || $m->exe === '' ? '' : Html::tag('code', Html::encode($m->exe)); },
      ],
      'uid',
      [
        'attribute' => 'regex',
        'filter' => [0 => 'Exact', 1 => 'Regular expression'],
        'value' => function ($m) { return $m->regex ? 'Regular expression' : 'Exact'; },
      ],
      [
        'attribute' => 'tree',
        'filter' => [0 => 'Match only', 1 => 'With tree'],
        'value' => function ($m) { return $m->tree ? 'With tree' : 'Match only'; },
      ],
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{update} {delete}',
      ],
    ],
  ]) ?>
</div>
