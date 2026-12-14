<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\SubscriptionCancellationSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Subscription Cancellations');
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
<div class="subscription-cancellation-index">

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
        'attribute' => 'subscription_id',
        'format' => 'raw',
        'value' => function ($model) {
          $baseURL = "https://dashboard.stripe.com/" . (\Yii::$app->sys->stripe_url_prefix !== false ? \Yii::$app->sys->stripe_url_prefix . 'subscriptions/' : 'subscriptions/');
          return '<small>' . Html::a(Html::encode($model->subscription_id), $baseURL . $model->subscription_id, ['target' => '_blank']) . '</small>';
        }
      ],
      'reason',
      'feedback',
      [
        'attribute' => 'comment',
        'value' => function ($model) {
          return mb_substr((string)$model->comment, 0, 80);
        }
      ],
      'created_at',
      'updated_at',
      ['class' => 'yii\grid\ActionColumn', 'template' => '{view} {delete}'],
    ],
  ]); ?>

  <?php Pjax::end(); ?>

</div>
