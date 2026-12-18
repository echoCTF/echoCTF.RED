<?php

use app\modules\moderation\models\SharedNetwork;
use yii\helpers\Html;
use yii\widgets\DetailView;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\moderation\models\SharedNetwork $model */
/** @var app\modules\activity\models\PlayerVpnHistorySearch $vpnSearch */
/** @var app\modules\activity\models\PlayerLastSearch $lastSearch */
/** @var app\modules\activity\models\SessionsSearch $sessionsSearch */
/** @var yii\data\ActiveDataProvider $vpnHistoryProvider */
/** @var yii\data\ActiveDataProvider $playerLastProvider */
/** @var yii\data\ActiveDataProvider $sessionsProvider */

$this->title = $model->cidr;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Shared Networks'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> ' . Html::encode($this->title) . ' Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
]);
echo yii\helpers\Markdown::process($this->render('help/' . $this->context->action->id), 'gfm');
yii\bootstrap5\Modal::end();
\yii\web\YiiAsset::register($this);
?>
<div class="shared-network-view">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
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
        'attribute' => 'cidr',
        'value' => function (SharedNetwork $model) {
          return $model->cidr;
        },
      ],
      'description',
      'created_at',
    ],
  ]) ?>

  <h2><?= Yii::t('app', 'Player VPN History') ?></h2>
  <?= GridView::widget([
    'dataProvider' => $vpnHistoryProvider,
    'filterModel' => $vpnSearch,
    'columns' => [
      'id',
      'player_id',
      ['class' => 'app\components\columns\ProfileColumn', 'attribute' => 'username'],
      [
        'attribute' => 'vpn_remote_address',
        'value' => function ($m) { return long2ip($m->vpn_remote_address); },
      ],
      [
        'attribute' => 'vpn_local_address',
        'value' => function ($m) { return long2ip($m->vpn_local_address); },
      ],
      'ts',
    ],
  ]) ?>

  <h2><?= Yii::t('app', 'Player Last') ?></h2>
  <?= GridView::widget([
    'dataProvider' => $playerLastProvider,
    'filterModel' => $lastSearch,
    'columns' => [
      ['attribute' => 'id', 'label' => Yii::t('app', 'Player ID')],
      ['class' => 'app\components\columns\ProfileColumn', 'attribute' => 'username'],
      ['attribute' => 'signup_ip', 'value' => function ($m) { return long2ip($m->signup_ip); }],
      ['attribute' => 'signin_ip', 'value' => function ($m) { return long2ip($m->signin_ip); }],
      ['attribute' => 'vpn_remote_address', 'value' => function ($m) { return long2ip($m->vpn_remote_address); }],
      ['attribute' => 'vpn_local_address', 'value' => function ($m) { return long2ip($m->vpn_local_address); }],
      'on_pui',
      'on_vpn',
    ],
  ]) ?>

  <h2><?= Yii::t('app', 'Sessions') ?></h2>
  <?= GridView::widget([
    'dataProvider' => $sessionsProvider,
    'filterModel' => $sessionsSearch,
    'columns' => [
      'player_id',
      ['class' => 'app\components\columns\ProfileColumn', 'attribute' => 'player'],
      'ipoctet',
      'id',
      'expire:dateTime',
      'ts:dateTime',
    ],
  ]) ?>

</div>
