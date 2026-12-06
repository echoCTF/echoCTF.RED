<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSessionDeleted */

$this->title = 'Update ' . $model->bundle;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Purged Audit Sessions', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->bundle, 'url' => ['view', 'bundle' => $model->bundle]];
$this->params['breadcrumbs'][] = 'Update';
?>
<div class="audit-deleted-update">
  <h1><?= Html::encode($this->title) ?></h1>
  <?= $this->render('_form', ['model' => $model]) ?>
</div>
