<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Groupings');
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> ' . Html::encode($this->title) . ' Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="grouping-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping'), ['create'], ['class' => 'btn btn-success']) ?>
    <?= Html::a(Yii::t('app', 'Import from sysconfig'), ['import'], [
      'class' => 'btn btn-warning',
      'data' => [
        'method' => 'post',
        'confirm' => Yii::t('app', 'Import the groupings of the academic sysconfig keys that are not in the list?'),
      ],
    ]) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      'name',
      'long',
      'short',
      'icon',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{update} {delete}',
        'visibleButtons' => [
          'delete' => function ($model) {
            return (int) $model->id !== 0;
          },
        ],
        'buttons' => [
          'delete' => function ($url, $model) {
            return Html::a('<i class="bi bi-trash"></i>', ['delete', 'id' => $model->id], [
              'title' => Yii::t('app', 'Delete'),
              'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Delete this grouping? Its players and teams move to group 0 and its filters, limit and news are deleted.')],
            ]);
          },
        ],
      ],
    ],
  ]); ?>

</div>
