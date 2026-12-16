<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingLimit $model */

$this->title = Yii::t('app', 'Create Grouping Limit');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Limits'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-limit-create">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', ['model' => $model]) ?>

</div>
