<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\data\ArrayDataProvider;

/* @var $this yii\web\View */
/* @var $model app\modules\infrastructure\models\Server */
/* @var $images array */
/* @var $error string|null */
?>
<h5><?= Yii::t('app', 'Images') ?></h5>
<?= Html::beginForm(['pull', 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
<div class="col-auto">
  <?= Html::textInput('image', '', ['class' => 'form-control', 'placeholder' => 'registry/image:tag', 'required' => true, 'size' => 50]) ?>
</div>
<div class="col-auto">
  <?= Html::submitButton(Yii::t('app', 'Pull'), ['class' => 'btn btn-warning']) ?>
</div>
<?= Html::endForm() ?>
<?php if ($error !== null) : ?>
  <div class="alert alert-danger"><?= Yii::t('app', 'Failed to connect to the docker API.') ?> <b><?= Html::encode($error) ?></b></div>
<?php else : ?>
  <?= GridView::widget([
    'id' => 'server-images',
    'dataProvider' => new ArrayDataProvider([
      'allModels' => $images,
      'sort' => false,
      'pagination' => false,
    ]),
    'columns' => ['tags', 'size:shortSize', 'created:datetime'],
  ]) ?>
<?php endif; ?>
