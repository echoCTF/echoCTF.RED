<?php

use app\modules\moderation\models\SharedNetwork;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\moderation\models\SharedNetwork $model */

$this->title = Yii::t('app', 'Update Shared Network: {cidr}', ['cidr' => $model->cidr]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Shared Networks'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->cidr, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('app', 'Update');
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> ' . Html::encode($this->title) . ' Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
]);
echo yii\helpers\Markdown::process($this->render('help/' . $this->context->action->id), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="shared-network-update">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', [
    'model' => $model,
  ]) ?>

</div>
