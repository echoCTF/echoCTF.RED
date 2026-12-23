<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\Grouping $model */

$this->title = Yii::t('app', 'Create Grouping');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Groupings'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-create">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', ['model' => $model]) ?>

</div>
