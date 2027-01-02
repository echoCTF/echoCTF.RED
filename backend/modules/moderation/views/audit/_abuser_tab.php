<?php

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
/* @var $review bool the pair is an entry of the review queue, not set for a session */
?>
<div class="pt-3">
  <?= $this->render('_abuser', ['model' => $model, 'review' => $review ?? false]) ?>
</div>
