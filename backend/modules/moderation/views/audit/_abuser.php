<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
?>
<?= Html::beginForm(['attach', 'id' => $model->id], 'post', ['class' => 'mb-3', 'style' => 'max-width:720px']) ?>
<div class="mb-2"><?= Html::textInput('player', $model->player ? $model->player->username : '', ['class' => 'form-control', 'placeholder' => 'player username or id']) ?></div>
<div class="mb-2"><?= Html::textInput('title', 'Audit session ' . $model->bundle, ['class' => 'form-control']) ?></div>
<div class="mb-2"><?= Html::textarea('body', implode("\n", $model->evidenceList), ['class' => 'form-control', 'rows' => 5]) ?></div>
<?= Html::submitButton('Add abuser entry', ['class' => 'btn btn-warning']) ?>
<?= Html::endForm() ?>
