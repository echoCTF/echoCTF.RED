<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\db\ActiveRecord $model */

$this->title = Yii::t('app', 'Update Grouping Filter Request {id}', ['id' => $model->id]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Filter Requests'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-filter-request-update">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', ['model' => $model]) ?>

</div>
