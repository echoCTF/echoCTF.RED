<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use app\modules\sales\models\SubscriptionEvent;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\SubscriptionEvent $model */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Subscription Events'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="subscription-event-view">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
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
      'player_id',
      ['label' => Yii::t('app', 'Username'), 'value' => $model->player->username ?? null],
      ['attribute' => 'type', 'value' => SubscriptionEvent::TYPES[$model->type] ?? $model->type],
      'price_id',
      'created_at',
    ],
  ]) ?>

</div>
