<?php

use app\modules\frontend\models\GroupingFilter;
use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilterSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Grouping Filters');
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
?>
<div class="grouping-filter-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping Filter'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      'name',
      [
        'attribute' => 'filter',
        'filter' => GroupingFilter::filterTypes(),
      ],
      'value',
      [
        'attribute' => 'grouping',
        'filter' => \app\modules\frontend\models\Grouping::filterOptions(\app\modules\frontend\models\GroupingFilter::find(), 'grouping'),
      ],
      'priority',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {update} {delete} {execute}',
        'buttons' => [
          'execute' => function ($url, $model) {
            return Html::a('<i class="bi bi-play-fill"></i>', $url, [
              'title' => Yii::t('app', 'Execute: move the players that are not under the grouping already and match the filter to the grouping'),
              'aria-label' => Yii::t('app', 'Execute'),
              'data' => [
                'confirm' => Yii::t('app', 'Move all the matching players to the grouping?'),
                'method' => 'post',
              ],
            ]);
          },
        ],
      ],
    ],
  ]); ?>

</div>
