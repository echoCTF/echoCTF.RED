<?php

use yii\helpers\Html;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $merged bool|null the commands of the bundles of a pair, one after the other */
/* @var $bundleFilter string[]|null bundle => its short name, the bundles of a pair that have commands */
/* @var $notice string|null an error of the ignore buttons */
/* @var $tab array action, id, url and route the tab was loaded from */
/* @var $commands array */
/* @var $ignored string[] exact command lines of the ignore list of the target */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $commandSearch app\modules\moderation\models\AuditCommandSearch */
/* @var $commandProvider yii\data\ArrayDataProvider */
?>
<?php
$merged = $merged ?? false;
$bundleFilter = $bundleFilter ?? [];
// the ignore list of the target is only for admins
$isAdmin = Yii::$app->user->identity->isAdmin;
?>
<div class="pt-3">
<?php if (!$commands) : ?>
  <h5>Commands (0)</h5>
  <p class="text-muted">No exec records readable for this session.</p>
<?php else : ?>
  <h5>Commands (<?= count($commands) ?>)</h5>
    <?php if ($isAdmin && !$merged && $model->target_id !== null) : ?>
      <p class="mt-2"><?= Html::a('Repeated commands', ['repeated', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
        <span class="text-muted small">commands that run many times, to add to the ignore list of the target</span></p>
    <?php endif; ?>
    <?php Pjax::begin(['id' => 'audit-commands', 'timeout' => 10000, 'enablePushState' => false, 'enableReplaceState' => false]); ?>
    <?php if (!empty($notice)) : ?>
      <div class="alert alert-danger"><?= Html::encode($notice) ?></div>
    <?php endif; ?>
    <?= $this->render('_commands_grid', ['model' => $model, 'merged' => $merged, 'bundleFilter' => $bundleFilter, 'tab' => $tab, 'ignored' => $ignored, 'evidenceRows' => $evidenceRows, 'commandSearch' => $commandSearch, 'commandProvider' => $commandProvider]) ?>
    <?php Pjax::end(); ?>
<?php endif; ?>
</div>
