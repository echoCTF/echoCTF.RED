<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\db\ActiveRecord $model */

$this->title = Yii::t('app', 'Create Grouping Invite Use');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grouping Invite Uses'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-invite-use-create">

  <h1><?= Html::encode($this->title) ?></h1>

  <?= $this->render('_form', ['model' => $model]) ?>

</div>
