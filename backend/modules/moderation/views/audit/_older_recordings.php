<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
// written by the analyzer, for the bundles of an older sensor
$recordings = $model->featureData['older_recordings'] ?? [];
?>
<?php if ($recordings) : ?>
  <div class="alert alert-warning">
    <?php foreach ($recordings as $recording) : ?>
      <strong>Older recording</strong>: <?= Html::encode(substr((string)($recording['bundle'] ?? ''), 0, 8)) ?>, bundle version <?= Html::encode($recording['version'] ?? '?') ?>. What can be wrong in it:
      <ol class="mb-0">
        <?php foreach ($recording['notes'] ?? [] as $note) : ?>
          <li><?= Html::encode($note) ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
