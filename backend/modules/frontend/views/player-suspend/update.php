<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\PlayerSuspend $model */

$this->title = Yii::t('app', 'Update Player Suspension');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Player Suspensions'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="player-suspend-update">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', ['model' => $model]) ?>

</div>
