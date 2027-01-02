<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
/* @var $review bool the pair is an entry of the review queue, not set for a session */
/* @var $abuser bool the form is on top of the page of the pair, not in its tab */
$pair = $model instanceof \app\modules\moderation\models\AuditPair;
?>
<?= Html::beginForm([$pair ? 'attach-pair' : 'attach', 'id' => $model->id, 'review' => empty($review) ? null : 1, 'abuser' => empty($abuser) ? null : 1], 'post', ['class' => 'mb-3', 'style' => 'max-width:720px']) ?>
<div class="mb-2"><?= Html::textInput('player', $model->player ? $model->player->username : '', ['class' => 'form-control', 'placeholder' => 'player username or id']) ?></div>
<div class="mb-2"><?= Html::textInput('title', 'Audit session ' . ($pair ? 'pair ' . $model->player_id . '/' . $model->target_id : $model->bundle), ['class' => 'form-control']) ?></div>
<div class="mb-2"><?= Html::textarea('body', implode("\n", \app\modules\moderation\models\AuditSession::pasteSplit($model->evidenceList, $model->featureData, $model->storyData)['lines']), ['class' => 'form-control', 'rows' => 5]) ?></div>
<?= Html::submitButton('Add abuser entry', ['class' => 'btn btn-warning']) ?>
<?= Html::endForm() ?>
