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
    <?= Html::a(Yii::t('app', 'Validate limits and send notices'), ['validate'], [
      'class' => 'btn btn-warning',
      'data' => [
        'method' => 'post',
        'confirm' => Yii::t('app', 'Check every limit and send the 90% or full notice of the groups that are due?'),
      ],
    ]) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      [
        'attribute' => 'grouping',
        'filter' => \app\modules\frontend\models\Grouping::filterOptions(\app\modules\frontend\models\GroupingLimit::find(), 'grouping'),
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
      'created_at',
      'updated_at',
      'ends_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {update} {reset} {delete}',
        'buttons' => [
          'reset' => function ($url, $model) {
            return Html::a('<i class="bi bi-arrow-counterclockwise"></i>', ['reset-notices', 'id' => $model->id], [
              'title' => Yii::t('app', 'Reset the notices sent'),
              'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Clear the 90% and the full notice sent of this limit?')],
            ]);
          },
        ],
      ],
    ],
  ]); ?>

</div>
