<?php

/* @var $this yii\web\View */
/* @var $summary array|null the summary.json of ctf-audit tools/summary.py, decoded */
/* @var $checks array[] the checks of the flags, by code (AuditController::flagChecks()) */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $actionSearch app\modules\moderation\models\AuditRowSearch */
/* @var $actionProvider yii\data\ArrayDataProvider */
/* @var $actionWhat string[] */
/* @var $actionUid string[] */
?>
<div class="pt-3">
  <?php if ($summary) : ?>
    <?= $this->render('_summary', ['summary' => $summary, 'outputSessions' => $outputSessions, 'evidenceRows' => $evidenceRows, 'checks' => $checks, 'actionSearch' => $actionSearch, 'actionProvider' => $actionProvider, 'actionWhat' => $actionWhat, 'actionUid' => $actionUid]) ?>
  <?php else : ?>
    <p class="text-muted">No summary yet, it is written by <code>audit/import</code>.</p>
  <?php endif; ?>
</div>
