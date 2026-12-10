<?php

/* @var $this yii\web\View */
/* @var $summary array|null the summary.json of ctf-audit tools/summary.py, decoded */
?>
<div class="pt-3">
  <?php if ($summary) : ?>
    <?= $this->render('_summary', ['summary' => $summary]) ?>
  <?php else : ?>
    <p class="text-muted">No summary yet, it is written by <code>audit/import</code>.</p>
  <?php endif; ?>
</div>
