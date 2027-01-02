<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\components\tabsx\TabsX;
use app\modules\llm\models\LlmProvider;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\controllers\AuditReviewController;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditPair */
/* @var $sessionProvider yii\data\ActiveDataProvider the sessions of the pair, for the grid of the index */
/* @var $headshot app\modules\activity\models\Headshot|null the headshot of the player on the target */
/* @var $writeups int writeups of the target */
/* @var $activated app\modules\activity\models\PlayerTargetHelp|null the player activated the writeups of the target */
/* @var $review bool opened from the review queue, a decision opens the next entry */
/* @var $abuser bool the Agent decision was made, show the abuser entry */
/* @var $waiting int entries that wait for a review */

// the replay player: the Replay tab is loaded later, so the script is always on the page
\app\assets\AuditAsset::register($this);
$this->title = 'Audit Merged Sessions ' . ($model->player->username ?? $model->player_id) . ' on ' . ($model->target->name ?? $model->target_id);
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Merged sessions', 'url' => ['pairs']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Merged Session Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['id' => 'audit-help-modal', 'class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/pair.md'), 'gfm');
yii\bootstrap5\Modal::end();

$badge = $model->verdict === 'LIKELY-AGENT' ? 'danger' : (strpos((string)$model->verdict, 'REVIEW') === 0 ? 'warning text-dark' : 'success');
$restarts = $model->featureData['restarts'] ?? [];
$tab = function ($name) use ($model) {
  return Url::to(['pair-tab', 'id' => $model->id, 'tab' => $name]);
};

// h, a, i decide, s skips (or goes on without an abuser entry); not while typing or in a dialog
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
<div class="audit-pair">
  <h1><?= Html::encode($this->title) ?>
    <?php if ($model->verdict !== null) : ?>
      <span class="badge bg-<?= $badge ?>"><?= Html::encode($model->verdict) ?></span>
      <span class="badge bg-secondary" <?= $model->evidenceTypes === null ? '' : ' title="' . $model->evidenceTypes . ' type' . ($model->evidenceTypes === 1 ? '' : 's') . ' of evidence"' ?>>score <?= (int)$model->score ?></span>
    <?php endif; ?>
  </h1>

  <p>
    <?= $this->render('_player_target', ['model' => $model, 'headshot' => $headshot, 'writeups' => $writeups, 'activated' => $activated]) ?>
    &middot; <?= Html::encode($model->started_at ?? '?') ?> to <?= Html::encode($model->ended_at ?? '?') ?>
    &middot; merged <?= Html::encode($model->analyzed_at ?? 'not yet') ?>
    &middot; Bundles: <?= (int)$model->sessions ?>
    <?php if ($review) : ?>
      &middot; <?= Html::a('Merged page', ['pair', 'id' => $model->id]) ?>
    <?php endif; ?>
    &middot; Waiting: <?= (int)$waiting ?>
  </p>

  <?= $this->render('_not_found', ['model' => $model, 'headshot' => $headshot]) ?>

  <?php if ($newSessions = $model->newSessions) : ?>
    <div class="alert alert-warning">
      Reviewed before. <?= count($newSessions) ?> bundle<?= count($newSessions) === 1 ? '' : 's' ?> added since:
      <?= implode(', ', array_map(function ($s) {
        return Html::encode(substr($s->bundle, 0, 8)) . ' (' . Html::encode($s->started_at ?? '?') . ')';
      }, $newSessions)) ?>.
    </div>
  <?php endif; ?>

  <?= $this->render('_older_recordings', ['model' => $model]) ?>

  <?php if ($abuser) : ?>
    <div class="alert alert-danger">Saved as <?= Html::encode(AuditSession::REVIEW_STATUSES['agent']) ?>.</div>
    <?= $this->render('_abuser', ['model' => $model, 'review' => $review, 'abuser' => true]) ?>
  <?php endif; ?>
  <?php if ($abuser && $review) : ?>
    <p><?= Html::a('Next without an abuser entry <kbd>s</kbd>', ['audit-review/next'], ['class' => 'btn btn-outline-secondary', 'data-review-key' => 's']) ?></p>
  <?php else : ?>
    <div class="d-flex gap-2 mb-3">
      <?php foreach (AuditReviewController::DECISIONS as $status => [$label, $key, $color]) : ?>
        <?= Html::beginForm(['audit-review/decide', 'id' => $model->id, 'review' => $review ? 1 : null], 'post') ?>
        <?= Html::hiddenInput('status', $status) ?>
        <?= Html::hiddenInput('merged', $model->merged_session_id) ?>
        <?= Html::submitButton($label . ' <kbd>' . $key . '</kbd>', ['class' => 'btn btn-lg btn-' . $color, 'data-review-key' => $key]) ?>
        <?= Html::endForm() ?>
      <?php endforeach; ?>
      <?= Html::a('Skip <kbd>s</kbd>', ['audit-review/skip', 'id' => $model->id], ['class' => 'btn btn-lg btn-outline-secondary', 'data-review-key' => 's']) ?>
    </div>
  <?php endif; ?>

  <?php
  // verdict and delete are for all the bundles of the pair, by the bulk action of the index
  $filters = function () use ($model, $review) {
    return Html::hiddenInput('pair', $model->id)
      . ($review ? Html::hiddenInput('review', 1) : '')
      . Html::hiddenInput('AuditSessionSearch[player_id]', $model->player_id)
      . Html::hiddenInput('AuditSessionSearch[target_id]', $model->target_id)
      . Html::hiddenInput('AuditSessionSearch[review_status]', '');
  };
  ?>
  <div class="row">
    <div class="col-auto">
      <?= Html::beginForm(['bulk'], 'post', ['class' => 'row g-2 mb-3']) ?>
      <?= $filters() ?>
      <div class="col-auto"><?= Html::dropDownList('op', $model->verdict === null ? null : 'verdict:' . $model->verdict, array_combine(array_map(function ($k) {
                              return 'verdict:' . $k;
                            }, array_keys(AuditSession::VERDICTS)), array_values(AuditSession::VERDICTS)), ['class' => 'form-select', 'prompt' => '-']) ?></div>
      <div class="col-auto"><?= Html::submitButton('Change verdict', ['class' => 'btn btn-primary']) ?></div>
      <?= Html::endForm() ?>
    </div>
    <div class="col-auto">
      <?= Html::beginForm(['bulk'], 'post', ['class' => 'mb-3']) ?>
      <?= $filters() ?>
      <?= Html::hiddenInput('op', 'delete') ?>
      <?= Html::submitButton('Delete from the database', ['class' => 'btn btn-danger', 'data-confirm' => 'Delete all the sessions of the pair from the database? The bundle files are kept and they will not be imported again.']) ?>
      <?= Html::endForm() ?>
    </div>
  </div>

  <?= $this->render('_sessions_grid', ['dataProvider' => $sessionProvider, 'searchModel' => null, 'newTab' => true]) ?>
  <?php if ($restarts) : ?>
    <p class="text-muted">Restarts:
      <?= implode(', ', array_map(function ($r) {
        return Html::encode(substr($r['from'], 0, 8) . ' to ' . substr($r['to'], 0, 8) . ', down ' . $r['down_s'] . 's');
      }, $restarts)) ?>
    </p>
  <?php endif; ?>

  <?= $this->render('_evidence_tab', ['model' => $model, 'strongest' => true]) ?>

  <?= TabsX::widget([
    'position' => TabsX::POS_ABOVE,
    'align' => TabsX::ALIGN_LEFT,
    'options' => ['class' => 'mb-3'],
    'pluginOptions' => [
      'enableCache' => false,
      'cacheTimeout' => 10000
    ],
    'items' => array_values(array_filter([
      [
        'label' => 'Analyzer features',
        'linkOptions' => ['data-url' => $tab('features')],
        'options' => ['id' => 'features-tab'],
        'active' => false,
      ],
      [
        'label' => 'Session story',
        'linkOptions' => ['data-url' => $tab('story')],
        'options' => ['id' => 'story-tab'],
        'active' => false,
      ],
      [
        'label' => 'Session summary',
        'linkOptions' => ['data-url' => $tab('summary')],
        'options' => ['id' => 'summary-tab'],
        'active' => false,
      ],
      [
        'label' => 'Commands',
        'linkOptions' => ['data-url' => $tab('commands')],
        'options' => ['id' => 'commands-tab'],
        'active' => false,
      ],
      [
        'label' => 'Timeline',
        'linkOptions' => ['data-url' => $tab('timeline')],
        'options' => ['id' => 'timeline-tab'],
        'active' => false,
      ],
      [
        'label' => 'Traffic',
        'linkOptions' => ['data-url' => $tab('traffic')],
        'options' => ['id' => 'traffic-tab'],
        'active' => false,
      ],
      [
        'label' => 'Replay',
        'linkOptions' => ['data-url' => $tab('replay')],
        'options' => ['id' => 'replay-tab'],
        'active' => false,
      ],
      // only when there is a provider to ask
      !LlmProvider::options() ? null : [
        'label' => 'LLM judgement',
        'linkOptions' => ['data-url' => Url::to(['/llm/audit-judgement/pair', 'id' => $model->id])],
        'options' => ['id' => 'llm-judgement-tab'],
        'active' => false,
      ],
      [
        'label' => 'Add abuser entry',
        'linkOptions' => ['data-url' => Url::to(['pair-tab', 'id' => $model->id, 'tab' => 'abuser', 'review' => $review ? 1 : null])],
        'options' => ['id' => 'abuser-tab'],
        'active' => false,
      ],
    ])),
  ]) ?>

  <!-- the replay player, shared by the Play buttons of the Replay tab -->
  <div class="modal fade" id="audit-player-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title font-monospace" id="audit-player-title"></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="audit-player"></div>
        </div>
      </div>
    </div>
  </div>
</div>