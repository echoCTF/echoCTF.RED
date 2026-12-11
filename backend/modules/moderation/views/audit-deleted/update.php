<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSessionDeleted */

$this->title = 'Update ' . $model->bundle;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Purged Audit Sessions', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->bundle, 'url' => ['view', 'bundle' => $model->bundle]];
$this->params['breadcrumbs'][] = 'Update';
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Purged Audit Session Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/form.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-deleted-update">
  <h1><?= Html::encode($this->title) ?></h1>
  <?= $this->render('_form', ['model' => $model]) ?>
</div>
