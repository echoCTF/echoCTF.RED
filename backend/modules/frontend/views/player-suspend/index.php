<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\PlayerSuspendSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Player Suspensions');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="player-suspend-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Suspend Player'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      ['class' => 'app\components\columns\ProfileColumn', 'attribute' => 'player'],
      'message:ntext',
      'reason:ntext',
      'created_at',
      ['class' => 'yii\grid\ActionColumn'],
    ],
  ]) ?>

</div>
