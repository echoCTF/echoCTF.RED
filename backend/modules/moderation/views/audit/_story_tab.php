<?php

/* @var $this yii\web\View */
/* @var $story array|null the JSON of ctf-audit tools/story.py, decoded */
/* @var $outputSessions int[] bundle => session id, the sessions whose output can be read */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $commandSearch app\modules\moderation\models\AuditRowSearch|null */
/* @var $commandProvider yii\data\ArrayDataProvider|null */
/* @var $commandWhat string[] */
/* @var $commandUid string[] */
/* @var $commandInput string[] */
?>
<div class="pt-3">
  <?php if ($story) : ?>
    <?= $this->render('_story', ['story' => $story, 'outputSessions' => $outputSessions, 'evidenceRows' => $evidenceRows, 'commandSearch' => $commandSearch, 'commandProvider' => $commandProvider, 'commandWhat' => $commandWhat, 'commandUid' => $commandUid, 'commandInput' => $commandInput]) ?>
  <?php else : ?>
    <p class="text-muted">No story yet, it is written by <code>audit/import</code>.</p>
  <?php endif; ?>
</div>
