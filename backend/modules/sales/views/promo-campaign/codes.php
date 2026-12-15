<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\sales\models\PromoCampaign $model */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Codes of {name}', ['name' => $model->name]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Promo Campaigns'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Codes');
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/codes.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="promo-campaign-codes">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Download CSV'), ['export', 'id' => $model->id], ['class' => 'btn btn-warning']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
      'id',
      [
        'attribute' => 'player_id',
        'label' => Yii::t('app', 'Player'),
        'format' => 'raw',
        'value' => function ($code) {
          return $code->player ? Html::a(Html::encode($code->player->username), ['/frontend/player/view', 'id' => $code->player_id]) : $code->player_id;
        },
      ],
      'code',
      'created_at',
      'redeemed_at',
      [
        'attribute' => 'redeemed_player_id',
        'label' => Yii::t('app', 'Redeemed by'),
        'format' => 'raw',
        'value' => function ($code) {
          if ($code->redeemed_player_id === null) {
            return null;
          }
          $name = $code->redeemedPlayer ? $code->redeemedPlayer->username : $code->redeemed_player_id;
          $link = Html::a(Html::encode($name), ['/frontend/player/view', 'id' => $code->redeemed_player_id]);
          return $code->passedOn ? $link . ' <span class="badge text-bg-warning">' . Yii::t('app', 'another player') . '</span>' : $link;
        },
      ],
      'redeemed_event',
    ],
  ]); ?>

</div>
