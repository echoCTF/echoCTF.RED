<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilterRequestSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Grouping Filter Requests');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-filter-request-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping Filter Request'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      [
        'attribute' => 'grouping_id',
        'label' => Yii::t('app', 'Grouping'),
        'filter' => \app\modules\frontend\models\Grouping::filterOptions(\app\modules\frontend\models\GroupingFilterRequest::find(), 'grouping_id'),
        'value' => function ($model) {
          return $model->grouping === null ? $model->grouping_id : $model->grouping_id . ': ' . $model->grouping->name;
        },
      ],
      [
        'attribute' => 'filter',
        'filter' => ['CIDR' => 'CIDR', 'EMAIL' => 'EMAIL', 'USERNAME' => 'USERNAME'],
      ],
      'value',
      [
        'attribute' => 'status',
        'filter' => ['pending' => 'pending', 'approved' => 'approved'],
      ],
      'created_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'header' => Html::a(
          '<i class="bi bi-trash-fill"></i>',
          ['delete-filtered', $searchModel->formName() => Yii::$app->request->get($searchModel->formName())],
          [
            'title' => Yii::t('app', 'Mass Delete filter requests'),
            'data-pjax' => '0',
            'data-method' => 'post',
            'data-confirm' => Yii::t('app', 'Are you sure you want to delete the currently filtered filter requests?'),
          ]
        ),
        'template' => '{approve} {reject} {update} {delete}',
        'visibleButtons' => [
          'approve' => function ($model) {
            return $model->status === 'pending';
          },
          'reject' => function ($model) {
            return $model->status === 'pending';
          },
          'update' => function ($model) {
            return $model->status === 'pending';
          },
        ],
        'buttons' => [
          'approve' => function ($url, $model) {
            return Html::a(Yii::t('app', 'Approve'), ['/frontend/grouping/approve-filter', 'id' => $model->id], ['class' => 'btn btn-sm btn-success', 'data-method' => 'post']);
          },
          'reject' => function ($url, $model) {
            return Html::a(Yii::t('app', 'Reject'), ['/frontend/grouping/reject-filter', 'id' => $model->id], ['class' => 'btn btn-sm btn-danger', 'data-method' => 'post']);
          },
        ],
      ],
    ],
  ]); ?>

</div>
