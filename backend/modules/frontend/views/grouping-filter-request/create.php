<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\db\ActiveRecord $model */

$this->title = Yii::t('app', 'Create Grouping Filter Request');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Filter Requests'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-filter-request-create">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', ['model' => $model]) ?>

</div>
