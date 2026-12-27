<?php

use app\modules\sales\models\SubscriptionEvent;
use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\SubscriptionEventSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Subscription Events');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="subscription-event-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Truncate'), ['truncate'], [
      'class' => 'btn btn-danger',
      'data' => [
        'confirm' => Yii::t('app', 'Are you sure you want to truncate this table?'),
        'method' => 'post',
      ],
    ]) ?>
  </p>

  <?php Pjax::begin(); ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      ['attribute' => 'id', 'headerOptions' => ['style' => 'width:20px']],
      [
        'attribute' => 'username',
        'value' => 'player.username',
      ],
      [
        'attribute' => 'type',
        'value' => function ($model) {
          return SubscriptionEvent::TYPES[$model->type] ?? $model->type;
        },
        'filter' => SubscriptionEvent::TYPES,
      ],
      'price_id',
      [
        'attribute' => 'product',
        'label' => Yii::t('app', 'Product'),
        'value' => function ($model) {
          return $model->price->product->name ?? null;
        },
      ],
      [
        'attribute' => 'cost',
        'label' => Yii::t('app', 'Cost'),
        'value' => function ($model) {
          return $model->price === null ? null : Yii::$app->formatter->asCurrency($model->price->unit_amount / 100, $model->price->currency);
        },
      ],
      'created_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {delete}',
        'header' => Html::a(
          '<i class="bi bi-trash3-fill"></i>',
          ['delete-filtered'],
          [
            'title' => 'Mass Delete subscription events',
            'data-pjax' => '0',
            'data' => [
              'method' => 'post',
              'params' => $searchModel->getAttributes(['id', 'player_id', 'type', 'price_id', 'created_at', 'username', 'product', 'cost']),
              'confirm' => 'Are you sure you want to delete the currently filtered subscription events?',
            ],
          ]
        ),
      ],
    ],
  ]); ?>

  <?php Pjax::end(); ?>

</div>
