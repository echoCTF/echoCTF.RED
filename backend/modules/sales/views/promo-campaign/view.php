<?php

use app\modules\sales\models\PromoCampaign;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\PromoCampaign $model */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Promo Campaigns'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/view.md'), 'gfm');
yii\bootstrap5\Modal::end();
$options = PromoCampaign::queryOptions();
$products = PromoCampaign::productOptions($model->appliesToProducts);
?>
<div class="promo-campaign-view">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
    <?= Html::a(Yii::t('app', 'Generate codes'), ['generate', 'id' => $model->id], [
      'class' => 'btn btn-success',
      'data' => [
        'confirm' => Yii::t('app', 'Create the Stripe codes for the players of the query that have none yet?'),
        'method' => 'post',
      ],
    ]) ?>
    <?= Html::a(Yii::t('app', 'Codes'), ['codes', 'id' => $model->id], ['class' => 'btn btn-info']) ?>
    <?= Html::a(Yii::t('app', 'Download CSV'), ['export', 'id' => $model->id], ['class' => 'btn btn-warning']) ?>
    <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id' => $model->id], [
      'class' => 'btn btn-danger',
      'data' => [
        'confirm' => Yii::t('app', 'Are you sure you want to delete this campaign?'),
        'method' => 'post',
      ],
    ]) ?>
  </p>

  <?= DetailView::widget([
    'model' => $model,
    'attributes' => [
      'id',
      'name',
      [
        'attribute' => 'query_id',
        'value' => $options[$model->query_id] ?? $model->query_id,
      ],
      [
        'attribute' => 'percent_off',
        'value' => rtrim(rtrim($model->percent_off, '0'), '.') . '%',
      ],
      [
        'attribute' => 'product_ids',
        'value' => $model->appliesToProducts
          ? implode(', ', array_map(function ($id) use ($products) {
            return $products[$id] ?? $id;
          }, $model->appliesToProducts))
          : Yii::t('app', 'All products'),
      ],
      [
        'attribute' => 'price_id',
        'value' => $model->price ? PromoCampaign::priceLabel($model->price) : ($model->price_id ?: Yii::t('app', 'No minimum')),
      ],
      [
        'attribute' => 'expires_at',
        'value' => $model->expires_at ?: Yii::t('app', 'Never'),
      ],
      [
        'attribute' => 'stripe_coupon_id',
        'value' => $model->stripe_coupon_id ?: Yii::t('app', 'Not generated yet'),
      ],
      [
        'label' => Yii::t('app', 'Generation'),
        'value' => $model->generate_queued_at
          ? Yii::t('app', 'Queued for the cron since {at}', ['at' => $model->generate_queued_at])
          : ($model->stripe_coupon_id ? Yii::t('app', 'Done') : Yii::t('app', 'Not generated yet')),
      ],
      [
        'label' => Yii::t('app', 'Codes'),
        'value' => $model->codes_count,
      ],
      [
        'label' => Yii::t('app', 'Redeemed'),
        'value' => $model->codes_count > 0
          ? $model->redeemed_count . ' (' . round($model->redeemed_count * 100 / $model->codes_count, 1) . '%)'
          : '0',
      ],
      [
        'label' => Yii::t('app', 'Used by another player'),
        'value' => $model->passed_on_count,
      ],
      'created_at',
      'updated_at',
    ],
  ]) ?>

  <h2 class="h4 mt-4"><?= Yii::t('app', 'Generate the codes') ?></h2>
  <p><?= Yii::t('app', 'The Generate codes button creates the Stripe coupon the first time, then one single use code for each player of the query that has none yet. When more than {limit} codes are to be created the button queues the campaign and the cron sales/generate-pending-promo creates them, a request that creates hundreds of codes could hit the time limit of the server. Press it again after the list changed, the players that have a code are skipped. The same can be run on the backend server:', ['limit' => \app\modules\sales\components\PromoGenerator::INLINE_LIMIT]) ?></p>
  <pre><code>./backend/yii promo/generate <?= (int) $model->id ?></code></pre>

</div>
