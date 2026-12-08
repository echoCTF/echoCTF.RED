<?php

use app\modules\frontend\models\PlayerBandwidthExclusion;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\PlayerBandwidthExclusionSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Player Bandwidth Exclusions');
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
?>
<div class="player-bandwidth-exclusion-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Player Bandwidth Exclusion'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?php Pjax::begin(); ?>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      [
        'attribute' => 'player_id',
        'headerOptions' => ['style' => 'width: 8rem'],
      ],
      ['class' => 'app\components\columns\ProfileColumn'],
      'created_at',
      [
        'class' => ActionColumn::class,
        'urlCreator' => function ($action, PlayerBandwidthExclusion $model, $key, $index, $column) {
          return Url::toRoute([$action, 'id' => $model->player_id]);
        },
      ],
    ],
  ]); ?>

  <?php Pjax::end(); ?>

</div>
