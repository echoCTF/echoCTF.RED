<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditTargetIgnore */

$this->title = 'Add an ignore entry';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Ignore List', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="audit-ignore-create">
  <h1><?= Html::encode($this->title) ?></h1>
  <?= $this->render('_form', ['model' => $model]) ?>
</div>
