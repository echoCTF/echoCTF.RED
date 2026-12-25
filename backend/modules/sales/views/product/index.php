<?php

use yii\helpers\Html;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\sales\models\ProductSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'Products');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Products'), 'url' => ['index']];
?>
<div class="product-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Product'), ['create'], ['class' => 'btn btn-success']) ?>
    <?= Html::a(Yii::t('app', 'Fetch from Stripe'), ['fetch-stripe'], ['class' => 'btn btn-warning', 'data-method' => 'post']) ?>
  </p>

  <?php // echo $this->render('_search', ['model' => $searchModel]);
  ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      [
        'attribute' => 'id',
        'format' => 'raw',
        'headerOptions' => ['style' => 'width: 15em'],
        'value' => function ($model) {
          if ($model->id == 'prod_vip')
            return "<small><abbr title='VIP Product'>prod_vip</abbr></small>";
          elseif ($model->id != '') {
            $baseURL = "https://dashboard.stripe.com/" . (\Yii::$app->sys->stripe_url_prefix !== false ? \Yii::$app->sys->stripe_url_prefix . 'products/' : 'products/');
            return '<small>' . Html::a($model->id, $baseURL . $model->id, ['target' => '_blank']) . '</small>';
          }

          return "";
        }
      ],
      [
        'attribute' => 'shortcode',
        'headerOptions' => ['style' => 'width: 12em'],
      ],
      'name',
      [
        'attribute' => 'active',
        'format' => 'boolean',
        'headerOptions' => ['style' => 'width: 5em'],
      ],
      [
        'attribute' => 'prices_count',
        'label' => Yii::t('app', 'Prices'),
        'headerOptions' => ['style' => 'width: 5em'],
        'value' => function ($model) {
          return count($model->prices);
        },
      ],
      [
        'attribute' => 'weight',
        'format' => 'integer',
        'headerOptions' => ['style' => 'width: 80px'],
      ],

      ['class' => 'yii\grid\ActionColumn'],
    ],
  ]); ?>


</div>