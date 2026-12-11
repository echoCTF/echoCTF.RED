<?php

use yii\helpers\Html;
use app\modules\moderation\models\AuditSession;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditSessionSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Sessions';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Sessions Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-index">
  <h1><?= Html::encode($this->title) ?></h1>

  <?php
  $filterFields = ['id', 'player_id', 'target_id', 'bundle', 'verdict', 'review_status', 'username', 'target_name', 'started_at', 'ended_at', 'bundle_version', 'lifetime', 'casts', 'score'];
  $total = $dataProvider->getTotalCount();
  $ops = [
    'set-deleted' => 'Set deleted',
    'delete' => 'Delete from the database',
    'Set verdict' => [],
    'Set review status' => [],
  ];
  foreach (AuditSession::VERDICTS as $k => $v) {
    $ops['Set verdict']['verdict:' . $k] = $v;
  }
  foreach (AuditSession::REVIEW_STATUSES as $k => $v) {
    $ops['Set review status']['status:' . $k] = $v;
  }
  ?>
  <?= Html::beginForm(['bulk'], 'post', ['class' => 'row g-2 mb-3 align-items-center']) ?>
  <?php foreach ($filterFields as $f) : ?>
    <?= Html::hiddenInput('AuditSessionSearch[' . $f . ']', (string)$searchModel->$f) ?>
  <?php endforeach; ?>
  <div class="col-auto">Operation on the <?= (int)$total ?> session(s) matching the filters:</div>
  <div class="col-auto"><?= Html::dropDownList('op', null, $ops, ['class' => 'form-select', 'prompt' => '-']) ?></div>
  <div class="col-auto">
    <?= Html::submitButton('Apply', [
      'class' => 'btn btn-warning',
      'disabled' => $total == 0,
      'data-confirm' => 'Apply the selected operation to the ' . (int)$total . ' session(s) matching the current filters?',
    ]) ?>
  </div>
  <?= Html::endForm() ?>

  <?= $this->render('_sessions_grid', ['dataProvider' => $dataProvider, 'searchModel' => $searchModel]) ?>
</div>