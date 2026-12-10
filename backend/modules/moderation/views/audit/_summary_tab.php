<?php

/* @var $this yii\web\View */
/* @var $summary array|null the summary.json of ctf-audit tools/summary.py, decoded */
/* @var $checks array[] the checks of the flags, by code (AuditController::flagChecks()) */
?>
<div class="pt-3">
  <?php if ($summary) : ?>
    <?= $this->render('_summary', ['summary' => $summary, 'checks' => $checks]) ?>
  <?php else : ?>
    <p class="text-muted">No summary yet, it is written by <code>audit/import</code>.</p>
  <?php endif; ?>
</div>
