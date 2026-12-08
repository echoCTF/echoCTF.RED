<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\PlayerBandwidthExclusion $model */

$this->title = Yii::t('app', 'Create Player Bandwidth Exclusion');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Player Bandwidth Exclusions'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="player-bandwidth-exclusion-create">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', [
    'model' => $model,
  ]) ?>

</div>
