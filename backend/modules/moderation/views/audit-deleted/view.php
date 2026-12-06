<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSessionDeleted */

$this->title = $model->bundle;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Purged Audit Sessions', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="audit-deleted-view">
  <h1><?= Html::encode($this->title) ?></h1>
  <p>
    <?= Html::a('Update', ['update', 'bundle' => $model->bundle], ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Remove', ['delete', 'bundle' => $model->bundle], [
      'class' => 'btn btn-danger',
      'data-method' => 'post',
      'data-confirm' => 'Remove this entry? audit/import will import the bundle again.',
    ]) ?>
  </p>
  <?= DetailView::widget([
    'model' => $model,
    'attributes' => ['bundle', 'deleted_at'],
  ]) ?>
</div>
