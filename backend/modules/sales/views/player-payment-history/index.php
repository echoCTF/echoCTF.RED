<?php

use app\modules\sales\models\PlayerPaymentHistory;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\PlayerPaymentHistorySearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Player Payment Histories');
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="player-payment-history-index">

  <h1><?= Html::encode($this->title) ?></h1>


  <?php Pjax::begin(); ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      [
        'attribute' => 'payment_id',
        'format' => 'raw',
        'value' => function ($model) {
          $baseURL = "https://dashboard.stripe.com/" . (\Yii::$app->sys->stripe_url_prefix !== false ? \Yii::$app->sys->stripe_url_prefix . 'payments/' : 'payments/');
          return '<small>' . Html::a($model->payment_id, $baseURL . $model->payment_id, ['target' => '_blank']) . '</small>';
        }
      ],
      [
        'attribute' => 'username',
        'value' => 'player.username',
      ],
      [
        'attribute' => 'amount',
        'format' => 'currency',
        'value' => function ($model) {
          return $model->amount / 100;
        }
      ],
      [
        'attribute' => 'card_fingerprint',
        'format' => 'raw',
        'value' => function ($model) {
          return '<small>' . Html::encode($model->card_fingerprint) . '</small>';
        }
      ],
      'created_at',
      [
        'class' => ActionColumn::className(),
        'template' => '{view} {delete}',
        'urlCreator' => function ($action, PlayerPaymentHistory $model, $key, $index, $column) {
          return Url::toRoute([$action, 'id' => $model->id]);
        }
      ],
    ],
  ]); ?>

  <?php Pjax::end(); ?>

</div>