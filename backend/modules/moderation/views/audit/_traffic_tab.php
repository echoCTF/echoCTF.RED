<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $traffic app\modules\activity\models\PlayerTargetTraffic|null */
?>
<div class="pt-3">
<h5>Traffic
  <?php if ($model->player_id !== null && $model->target_id !== null) : ?>
    <?= Html::a('Open', ['/activity/player-target-traffic/index', 'PlayerTargetTrafficSearch' => ['player_id' => $model->player_id, 'target_id' => $model->target_id]], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
  <?php endif; ?>
</h5>
<?php if ($model->player_id === null || $model->target_id === null) : ?>
  <p class="text-muted">Attach a player and a target to see their traffic.</p>
<?php elseif ($traffic === null) : ?>
  <p class="text-muted">No traffic recorded between this player and this target.</p>
<?php else : ?>
  <?php
  $size = function ($value) {
    return Html::tag('span', Yii::$app->formatter->asShortSize($value, 2), ['title' => $value]);
  };
  ?>
  <p class="text-muted small">Totals of the player and the target, not limited to this session. Sent is player to target, received is target to player.</p>
  <table class="table table-sm table-striped w-auto">
    <thead>
      <tr>
        <th>Packets sent</th>
        <th>Packets received</th>
        <th>Bytes sent</th>
        <th>Bytes received</th>
        <th>First seen</th>
        <th>Last seen</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td><?= Yii::$app->formatter->asInteger($traffic->packets_sent) ?></td>
        <td><?= Yii::$app->formatter->asInteger($traffic->packets_received) ?></td>
        <td><?= $size($traffic->bytes_sent) ?></td>
        <td><?= $size($traffic->bytes_received) ?></td>
        <td><?= Html::encode($traffic->first_seen) ?></td>
        <td><?= Html::encode($traffic->last_seen) ?></td>
      </tr>
    </tbody>
  </table>
<?php endif; ?>
</div>
