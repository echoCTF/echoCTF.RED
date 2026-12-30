<?php

use yii\helpers\Html;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditMatch;
use app\modules\moderation\controllers\AuditMatchController;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditMatch */
/* @var $abuser bool the match was confirmed, show the abuser entry */
/* @var $sessions app\modules\moderation\models\AuditSession[] the sessions of the bundles of the match */

$kind = AuditMatch::KINDS[$model->kind] ?? $model->kind;
$players = array_filter([$model->player, $model->playerB]);
$this->title = 'Audit Match ' . $model->id . ': ' . $kind;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Matches', 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Matches Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();

// c, d decide, s skips (or goes on without an abuser entry); not while typing or in a dialog
$this->registerJs(<<<'JS'
document.addEventListener('keydown', function (ev) {
  if (ev.ctrlKey || ev.metaKey || ev.altKey || ev.repeat || ev.target.closest('input,textarea,select,[contenteditable]') || document.querySelector('.modal.show')) {
    return;
  }
  var el = document.querySelector('[data-review-key="' + ev.key.toLowerCase() + '"]');
  if (el) {
    ev.preventDefault();
    el.click();
  }
});
JS);
?>
<div class="audit-match-view">
  <h1><?= Html::encode($this->title) ?>
    <span class="badge bg-secondary"><?= Html::encode(AuditMatch::REVIEW_STATUSES[$model->review_status] ?? $model->review_status) ?></span>
  </h1>
  <p>
    <?= implode(' and ', array_map(function ($p) {
      return ProfileLink::widget(['player_id' => $p->id, 'username' => $p->username, 'actions' => false]);
    }, $players)) ?>
    <?php if ($model->target !== null) : ?>
      on <?= Html::a(Html::encode($model->target->name), ['/infrastructure/target/full-view', 'id' => $model->target_id]) ?>
    <?php endif; ?>
    &middot; Last changed <?= Html::encode($model->updated_at) ?>
  </p>

  <?php if ($abuser) : ?>
    <div class="alert alert-danger">Saved as <?= Html::encode(AuditMatch::REVIEW_STATUSES['confirmed']) ?>.</div>
    <?= Html::beginForm(['attach', 'id' => $model->id], 'post', ['class' => 'mb-3', 'style' => 'max-width:720px']) ?>
    <div class="mb-2"><?= Html::dropDownList('player', null, \yii\helpers\ArrayHelper::map($players, 'id', 'username'), ['class' => 'form-select', 'aria-label' => 'Player']) ?></div>
    <div class="mb-2"><?= Html::textInput('title', 'Audit match ' . $model->id . ': ' . $kind, ['class' => 'form-control']) ?></div>
    <div class="mb-2"><?= Html::textarea('body', implode("\n", array_merge(
      array_map(function ($f) {
        return $f[0] . ': ' . $f[1];
      }, $model->figureList),
      ['bundles: ' . implode(' ', $model->bundleList)]
    )), ['class' => 'form-control', 'rows' => 6]) ?></div>
    <?= Html::submitButton('Add abuser entry', ['class' => 'btn btn-warning']) ?>
    <?= Html::endForm() ?>
    <p><?= Html::a('Next without an abuser entry <kbd>s</kbd>', ['next'], ['class' => 'btn btn-outline-secondary', 'data-review-key' => 's']) ?></p>
  <?php else : ?>
    <div class="d-flex gap-2 mb-3">
      <?php foreach (AuditMatchController::DECISIONS as $status => [$label, $key, $color]) : ?>
        <?= Html::beginForm(['decide', 'id' => $model->id], 'post') ?>
        <?= Html::hiddenInput('status', $status) ?>
        <?= Html::hiddenInput('updated', $model->updated_at) ?>
        <?= Html::submitButton($label . ' <kbd>' . $key . '</kbd>', ['class' => 'btn btn-lg btn-' . $color, 'data-review-key' => $key]) ?>
        <?= Html::endForm() ?>
      <?php endforeach; ?>
      <?= Html::a('Skip <kbd>s</kbd>', ['skip', 'id' => $model->id], ['class' => 'btn btn-lg btn-outline-secondary', 'data-review-key' => 's']) ?>
    </div>
  <?php endif; ?>

  <table class="table table-sm w-auto">
    <?php foreach ($model->figureList as $figure) : ?>
      <tr><th><?= Html::encode($figure[0]) ?></th><td><?= Html::encode($figure[1]) ?></td></tr>
    <?php endforeach; ?>
  </table>

  <h3>Sessions</h3>
  <table class="table table-sm table-striped">
    <tr><th>Bundle</th><th>Player</th><th>Target</th><th>Started at</th><th>Ended at</th><th>Score</th><th>Verdict</th></tr>
    <?php foreach ($sessions as $s) : ?>
      <tr>
        <td><?= Html::a(Html::encode(substr($s->bundle, 0, 8)), ['audit/view', 'id' => $s->id], ['title' => $s->bundle]) ?></td>
        <td><?= $s->player_id === null ? '-' : ProfileLink::widget(['player_id' => $s->player_id, 'username' => $s->player->username ?? '', 'actions' => false]) ?></td>
        <td><?= $s->target === null ? '-' : Html::a(Html::encode($s->target->name), ['/infrastructure/target/full-view', 'id' => $s->target_id]) ?></td>
        <td><?= Html::encode($s->started_at) ?></td>
        <td><?= Html::encode($s->ended_at) ?></td>
        <td><?= Html::encode($s->score) ?></td>
        <td><?= Html::encode($s->verdict) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <?php if ($model->commandList) : ?>
    <h3>Shared commands</h3>
    <pre><?= Html::encode(implode("\n", $model->commandList)) ?></pre>
  <?php endif; ?>
</div>
