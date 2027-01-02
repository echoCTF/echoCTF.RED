<?php

use yii\helpers\Html;
use app\modules\activity\models\PlayerVsTargetForm;

/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
/* @var $headshot app\modules\activity\models\Headshot|null the headshot of the player on the target */
// what the Player vs Target Progress page shows with an x
$missing = [];
$total = 0;
if ($headshot === null && $model->player !== null && $model->target !== null) {
  $progress = new PlayerVsTargetForm(['player_id' => $model->player_id, 'target_id' => $model->target_id]);
  foreach ($model->target->findings as $finding) {
    $total++;
    if (!$progress->hasFinding($finding->id)) {
      $missing[] = Html::encode($finding->port . '/' . $finding->protocol . ' ' . $finding->name);
    }
  }
  foreach ($model->target->treasures as $treasure) {
    $total++;
    if (!$progress->hasTreasure($treasure->id)) {
      // the location of a flag that is a file name has the flag
      $location = str_replace((string)$treasure->code, '', (string)$treasure->location);
      $missing[] = Html::encode($treasure->category) . ' <code>[' . Html::encode($location) . ']</code> ' . $treasure->name . ' ' . $treasure->points;
    }
  }
}
?>
<?php if ($missing) : ?>
  <p>Not found yet (<?= count($missing) ?> of <?= $total ?>):<br />
    <?= implode('<br/>', $missing) ?>
  </p>
<?php endif; ?>