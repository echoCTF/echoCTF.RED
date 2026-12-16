<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\PlayerSuspend $model */

$this->title = Yii::t('app', 'Player Suspension') . ' ' . $model->player->username;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Player Suspensions'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="player-suspend-view">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Update'), ['update', 'id' => $model->player_id], ['class' => 'btn btn-primary']) ?>
    <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id' => $model->player_id], [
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
      [
        'attribute' => 'player_id',
        'format' => 'raw',
        'value' => Html::a(Html::encode($model->player->username), ['/frontend/profile/view-full', 'id' => $model->player->profile->id]),
      ],
      'type',
      'message:ntext',
      'reason:ntext',
      'created_at',
    ],
  ]) ?>

</div>
