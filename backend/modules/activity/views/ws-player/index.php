<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var bool $available */

$this->title = Yii::t('app', 'WS Connected Players');
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
?>
<div class="ws-player-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <?php if (!$available): ?>
    <div class="alert alert-warning">ws-server unavailable</div>
  <?php endif; ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
      'id',
      ['class' => 'app\components\columns\ProfileColumn', 'idkey' => 'profile.id', 'field' => 'username'],
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{reload} {api-notifications}',
        'buttons' => [
          'reload' => function ($url) {
            return Html::a('<i class="fas fa-sync"></i>', $url, ['title' => 'Reload page', 'data-method' => 'post']);
          },
          'api-notifications' => function ($url) {
            return Html::a('<i class="fas fa-bell"></i>', $url, ['title' => 'Fetch notifications', 'data-method' => 'post']);
          },
        ],
      ],
    ],
  ]); ?>

</div>
