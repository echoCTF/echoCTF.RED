<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\components\tabsx\TabsX;
use app\modules\llm\models\LlmProvider;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\controllers\AuditReviewController;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditPair */
/* @var $sessionProvider yii\data\ActiveDataProvider the sessions of the entry */
/* @var $abuser bool the Agent decision was made, show the abuser entry */
/* @var $waiting int entries that wait for a review */
/* @var $headshot app\modules\activity\models\Headshot|null */
/* @var $writeups int writeups of the target */
/* @var $activated app\modules\activity\models\PlayerTargetHelp|null */

// the replay player: the Replay tab is loaded later, so the script is always on the page
\app\assets\AuditAsset::register($this);
$this->title = 'Audit Review ' . ($model->player->username ?? $model->player_id) . ' on ' . ($model->target->name ?? $model->target_id);
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Review', 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Review Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();

$badge = $model->verdict === 'LIKELY-AGENT' ? 'danger' : (strpos((string)$model->verdict, 'REVIEW') === 0 ? 'warning text-dark' : 'success');
// the tabs of the merged page, they are served by the audit controller
$tabs = [];
foreach (['features' => 'Analyzer features', 'story' => 'Session story', 'summary' => 'Session summary', 'commands' => 'Commands', 'timeline' => 'Timeline', 'traffic' => 'Traffic', 'replay' => 'Replay'] as $name => $label) {
  $tabs[] = [
    'label' => $label,
    'linkOptions' => ['data-url' => Url::to(['audit/pair-tab', 'id' => $model->id, 'tab' => $name])],
    'options' => ['id' => $name . '-tab'],
    'active' => false,
  ];
}
// only when there is a provider to ask
if (LlmProvider::options()) {
  $tabs[] = [
    'label' => 'LLM judgement',
    'linkOptions' => ['data-url' => Url::to(['/llm/audit-judgement/pair', 'id' => $model->id])],
    'options' => ['id' => 'llm-judgement-tab'],
    'active' => false,
  ];
}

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
<div class="audit-review-view">
  <h1><?= Html::encode($this->title) ?>
    <span class="badge bg-<?= $badge ?>"><?= Html::encode($model->verdict) ?></span>
    <span class="badge bg-secondary">score <?= (int)$model->score ?></span>
  </h1>
  <p>
    <?= $this->render('@app/modules/moderation/views/audit/_player_target', ['model' => $model, 'headshot' => $headshot, 'writeups' => $writeups, 'activated' => $activated]) ?>
    &middot; <?= Html::encode($model->started_at ?? '?') ?> to <?= Html::encode($model->ended_at ?? '?') ?>
    &middot; Bundles: <?= (int)$model->sessions ?>
    &middot; <?= Html::a('Merged page', ['audit/pair', 'id' => $model->id]) ?>
    &middot; Waiting: <?= (int)$waiting ?>
  </p>

  <?= $this->render('@app/modules/moderation/views/audit/_not_found', ['model' => $model, 'headshot' => $headshot]) ?>

  <?php if ($newSessions = $model->newSessions) : ?>
    <div class="alert alert-warning">
      Reviewed before. <?= count($newSessions) ?> bundle<?= count($newSessions) === 1 ? '' : 's' ?> added since:
      <?= implode(', ', array_map(function ($s) {
        return Html::encode(substr($s->bundle, 0, 8)) . ' (' . Html::encode($s->started_at ?? '?') . ')';
      }, $newSessions)) ?>.
    </div>
  <?php endif; ?>

  <?= $this->render('@app/modules/moderation/views/audit/_older_recordings', ['model' => $model]) ?>

  <?php if ($abuser) : ?>
    <div class="alert alert-danger">Saved as <?= Html::encode(AuditSession::REVIEW_STATUSES['agent']) ?>.</div>
    <?= $this->render('@app/modules/moderation/views/audit/_abuser', ['model' => $model]) ?>
    <p><?= Html::a('Next without an abuser entry <kbd>s</kbd>', ['next'], ['class' => 'btn btn-outline-secondary', 'data-review-key' => 's']) ?></p>
  <?php else : ?>
    <div class="d-flex gap-2 mb-3">
      <?php foreach (AuditReviewController::DECISIONS as $status => [$label, $key, $color]) : ?>
        <?= Html::beginForm(['decide', 'id' => $model->id], 'post') ?>
        <?= Html::hiddenInput('status', $status) ?>
        <?= Html::hiddenInput('merged', $model->merged_session_id) ?>
        <?= Html::submitButton($label . ' <kbd>' . $key . '</kbd>', ['class' => 'btn btn-lg btn-' . $color, 'data-review-key' => $key]) ?>
        <?= Html::endForm() ?>
      <?php endforeach; ?>
      <?= Html::a('Skip <kbd>s</kbd>', ['skip', 'id' => $model->id], ['class' => 'btn btn-lg btn-outline-secondary', 'data-review-key' => 's']) ?>
    </div>
  <?php endif; ?>

  <?= $this->render('@app/modules/moderation/views/audit/_sessions_grid', ['dataProvider' => $sessionProvider, 'searchModel' => null, 'newTab' => true]) ?>

  <?= $this->render('@app/modules/moderation/views/audit/_evidence_tab', ['model' => $model, 'strongest' => true]) ?>

  <?= TabsX::widget([
    'position' => TabsX::POS_ABOVE,
    'align' => TabsX::ALIGN_LEFT,
    'options' => ['class' => 'mb-3'],
    'pluginOptions' => ['enableCache' => false, 'cacheTimeout' => 10000],
    'items' => $tabs,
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
