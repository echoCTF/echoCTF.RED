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
      'grouping',
      'priority',
      ['class' => 'yii\grid\ActionColumn'],
    ],
  ]); ?>

</div>
