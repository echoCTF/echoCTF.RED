<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilter $model */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Filters'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="grouping-filter-view">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
    <?= Html::a(Yii::t('app', 'Execute'), ['execute', 'id' => $model->id], [
      'class' => 'btn btn-warning',
      'title' => Yii::t('app', 'Move the players that are not under the grouping already and match the filter to the grouping'),
      'data' => [
        'confirm' => Yii::t('app', 'Move all the matching players to the grouping?'),
        'method' => 'post',
      ],
    ]) ?>
    <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id' => $model->id], [
      'class' => 'btn btn-danger',
      'data' => [
        'confirm' => Yii::t('app', 'Are you sure you want to delete this item?'),
        'method' => 'post',
      ],
    ]) ?>
  </p>

  <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
      'id',
      'name',
      'filter',
      'value',
      'grouping',
      'priority',
    ],
  ]) ?>

  <h3><?= Yii::t('app', 'Matching players') ?></h3>
  <p>
    <?= Yii::t('app', '{count,plural,=0{No players} =1{One player} other{# players}} not under grouping {grouping} match this filter.', ['count' => $dataProvider->totalCount, 'grouping' => $model->grouping]) ?>
  </p>
  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
      'id',
      ['class' => 'app\components\columns\ProfileColumn', 'attribute' => 'username', 'field' => 'username', 'idkey' => 'profile.id'],
      'email',
      'academic',
    ],
  ]); ?>

</div>
