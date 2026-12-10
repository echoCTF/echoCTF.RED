<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $casts string[] */
/* @var $others string[] */
/* @var $hidden array */
?>
<div class="pt-3">
<p><?= Html::a('Download bundle', ['bundle', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?></p>
<?php if (!$casts && !$hidden) : ?>
  <p class="text-muted">Not converted yet.</p>
<?php endif; ?>
<?php if ($casts) : ?>
  <p class="text-muted small"><?= count($casts) ?> playable capture(s). A capture is only loaded when you press Play.</p>
  <table class="table table-sm table-striped w-auto">
    <tbody>
      <?php foreach ($casts as $cast) : ?>
        <tr>
          <td class="font-monospace"><?= Html::encode($cast) ?></td>
          <td>
            <button type="button" class="btn btn-sm btn-primary audit-play"
              data-cast="<?= Html::encode(Url::to(['artifact', 'id' => $model->id, 'name' => $cast])) ?>"
              data-title="<?= Html::encode($cast) ?>"><i class="bi bi-play-fill"></i> Play</button>
            <?= Html::a('download', ['artifact', 'id' => $model->id, 'name' => $cast], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<?php if ($hidden) : ?>
  <p class="text-muted small">
    <?php
    $parts = [];
    foreach ($hidden as $kind => $n) {
      $parts[] = Html::encode($n . ' ' . $kind . ' cast' . ($n === 1 ? '' : 's'));
    }
    echo 'Not listed: ' . implode(', ', $parts) . '. Their content is in the Timeline tab and the bundle download.';
    ?>
  </p>
<?php endif; ?>
<?php if ($others) : ?>
  <p>For <code>scriptreplay</code>:
    <?php foreach ($others as $n) : ?>
      <?= Html::a(Html::encode($n), ['artifact', 'id' => $model->id, 'name' => $n], ['class' => 'me-2']) ?>
    <?php endforeach; ?>
  </p>
<?php endif; ?>
</div>
