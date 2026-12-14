<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $cards */
/** @var yii\data\ArrayDataProvider $ips */

$this->title = Yii::t('app', 'Shared Payments');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales Dashboard'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/shared-payments.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="shared-payments">
  <h1><?= Html::encode($this->title) ?></h1>

  <h2><?= Yii::t('app', 'Same card') ?></h2>
  <?= GridView::widget([
    'dataProvider' => $cards,
    'columns' => [
      ['attribute' => 'card_fingerprint', 'label' => Yii::t('app', 'Card fingerprint')],
      ['attribute' => 'players', 'label' => Yii::t('app', 'Players')],
      ['attribute' => 'usernames', 'label' => Yii::t('app', 'Usernames')],
    ],
  ]) ?>

  <h2><?= Yii::t('app', 'Same IP') ?></h2>
  <?= GridView::widget([
    'dataProvider' => $ips,
    'columns' => [
      ['attribute' => 'kind', 'label' => Yii::t('app', 'IP of')],
      ['attribute' => 'ip', 'label' => Yii::t('app', 'IP')],
      ['attribute' => 'players', 'label' => Yii::t('app', 'Players')],
      ['attribute' => 'usernames', 'label' => Yii::t('app', 'Usernames')],
    ],
  ]) ?>
</div>
