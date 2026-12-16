<?php

use app\modules\frontend\models\GroupingLimit;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingLimit $model */

$this->title = Yii::t('app', 'Grouping Limit') . ' ' . $model->grouping . ': ' . Yii::$app->sys->{'academic_' . $model->grouping . 'short'};
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Limits'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);

$product = null;
if ($model->product_id) {
  $name = (new \yii\db\Query())->select('name')->from('product')->where(['id' => $model->product_id])->scalar();
  $product = $name ? $name . ' (' . $model->product_id . ')' : $model->product_id;
}
$yes = Yii::t('app', 'Yes');
$no = Yii::t('app', 'No');
$notSent = Yii::t('app', 'not sent');
$default = function ($value, $defaultValue) {
  return $value !== null && $value !== '' ? $value : Yii::t('app', 'Default ({t})', ['t' => $defaultValue]);
};
?>
<div class="grouping-limit-view">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
    <?= Html::a(Yii::t('app', 'Reset the notices sent'), ['reset-notices', 'id' => $model->id], [
      'class' => 'btn btn-warning',
      'data' => [
        'confirm' => Yii::t('app', 'Clear the 90% and the full notice sent of this limit?'),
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
      [
        'attribute' => 'grouping',
        'value' => $model->grouping . ': ' . Yii::$app->sys->{'academic_' . $model->grouping . 'short'},
      ],
      ['attribute' => 'product_id', 'label' => Yii::t('app', 'Product'), 'value' => $product],
      'max_players',
      ['label' => Yii::t('app', 'Counted players'), 'value' => $model->getPlayerCount()],
      ['label' => Yii::t('app', 'Players by status'), 'value' => $model->getStatusSummary()],
      ['label' => Yii::t('app', 'Closed'), 'value' => $model->getIsClosed() ? $yes : $no],
      ['attribute' => 'ends_at', 'value' => $model->ends_at ?: Yii::t('app', 'never ends')],
      ['attribute' => 'strict', 'value' => $model->strict ? $yes : $no],
      [
        'attribute' => 'message',
        'format' => 'ntext',
        'value' => $default($model->message, GroupingLimit::defaultMessage((bool) $model->strict)),
      ],
      ['attribute' => 'notify_email', 'value' => $model->notify_email ? $yes : $no],
      ['attribute' => 'notify_discord', 'value' => $model->notify_discord ? $yes : $no],
      'discord_webhook',
      'admin_email',
      ['attribute' => 'warning_template', 'value' => $default($model->warning_template, GroupingLimit::DEFAULT_WARNING_TEMPLATE)],
      ['attribute' => 'full_template', 'value' => $default($model->full_template, GroupingLimit::DEFAULT_FULL_TEMPLATE)],
      ['attribute' => 'notified_warning_at', 'value' => $model->notified_warning_at ?: $notSent],
      ['attribute' => 'notified_full_at', 'value' => $model->notified_full_at ?: $notSent],
      'created_at',
      'updated_at',
    ],
  ]) ?>

</div>
