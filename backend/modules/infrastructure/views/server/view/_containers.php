<?php

use yii\helpers\Html;
use yii\grid\GridView;
use yii\data\ArrayDataProvider;

/* @var $this yii\web\View */
/* @var $containers array */
/* @var $error string|null */
?>
<h5><?= Yii::t('app', 'Containers') ?></h5>
<?php if ($error !== null) : ?>
  <div class="alert alert-danger"><?= Yii::t('app', 'Failed to connect to the docker API.') ?> <b><?= Html::encode($error) ?></b></div>
<?php else : ?>
  <?= GridView::widget([
    'id' => 'server-containers',
    'dataProvider' => new ArrayDataProvider([
      'allModels' => $containers,
      'sort' => false,
      'pagination' => false,
    ]),
    'columns' => ['name', 'image', 'state', 'status'],
  ]) ?>
<?php endif; ?>
