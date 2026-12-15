<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingLimitSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Grouping Limits');
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="grouping-limit-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping Limit'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      [
        'attribute' => 'grouping',
        'value' => function ($model) {
          return $model->grouping . ': ' . Yii::$app->sys->{'academic_' . $model->grouping . 'short'};
        },
      ],
      'product_id',
      'max_players',
      [
        'attribute' => 'player_count',
        'label' => Yii::t('app', 'Counted players'),
      ],
      [
        'attribute' => 'strict',
        'format' => 'boolean',
        'filter' => [1 => Yii::t('app', 'Yes'), 0 => Yii::t('app', 'No')],
      ],
      [
        'attribute' => 'closed',
        'label' => Yii::t('app', 'Closed'),
        'format' => 'boolean',
        'filter' => [1 => Yii::t('app', 'Yes'), 0 => Yii::t('app', 'No')],
        'value' => function ($model) {
          return (bool) $model->closed;
        },
      ],
      'admin_email',
      'warning_template',
      'full_template',
      'notified_warning_at',
      'notified_full_at',
      'created_at',
      'updated_at',
      'ends_at',
      ['class' => 'yii\grid\ActionColumn', 'template' => '{update} {delete}'],
    ],
  ]); ?>

</div>
