<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Promo Campaigns');
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="promo-campaign-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Promo Campaign'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
      'id',
      'name',
      [
        'attribute' => 'query_id',
        'value' => function ($model) {
          $options = \app\modules\sales\models\PromoCampaign::queryOptions();
          return $options[$model->query_id] ?? $model->query_id;
        },
      ],
      [
        'attribute' => 'percent_off',
        'value' => function ($model) {
          return rtrim(rtrim($model->percent_off, '0'), '.') . '%';
        },
      ],
      'expires_at',
      [
        'attribute' => 'codes_count',
        'label' => Yii::t('app', 'Codes'),
      ],
      [
        'attribute' => 'redeemed_count',
        'label' => Yii::t('app', 'Redeemed'),
      ],
      [
        'attribute' => 'passed_on_count',
        'label' => Yii::t('app', 'Used by another player'),
      ],
      [
        'label' => Yii::t('app', 'Rate'),
        'value' => function ($model) {
          return $model->codes_count > 0 ? round($model->redeemed_count * 100 / $model->codes_count, 1) . '%' : '';
        },
      ],
      'created_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view} {update}',
      ],
    ],
  ]); ?>

</div>
