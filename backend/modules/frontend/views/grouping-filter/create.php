<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingFilter $model */

$this->title = Yii::t('app', 'Create Grouping Filter');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Filters'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-filter-create">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', [
    'model' => $model,
  ]) ?>

</div>
