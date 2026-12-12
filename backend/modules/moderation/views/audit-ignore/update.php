<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditTargetIgnore */

$this->title = 'Update the ignore entry';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Ignore List', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Ignore Entry Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/form.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-ignore-update">
  <h1><?= Html::encode($this->title) ?></h1>
  <?= $this->render('_form', ['model' => $model]) ?>
</div>
