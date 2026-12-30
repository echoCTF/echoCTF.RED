<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditSessionSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Sessions';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Sessions Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-index">
  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_sessions_grid', ['dataProvider' => $dataProvider, 'searchModel' => $searchModel]) ?>
</div>