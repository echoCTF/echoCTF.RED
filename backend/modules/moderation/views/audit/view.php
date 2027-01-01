<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\modules\llm\models\LlmProvider;
use app\modules\moderation\models\AuditSession;
use app\components\tabsx\TabsX;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $headshot app\modules\activity\models\Headshot|null the headshot of the player on the target */
/* @var $writeups int writeups of the target */
/* @var $activated app\modules\activity\models\PlayerTargetHelp|null the player activated the writeups of the target */
/* @var $pair app\modules\moderation\models\AuditPair|null the sessions of the player on the target, merged */

$this->title = 'Audit Session ' . $model->bundle;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Sessions', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->bundle;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Session Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['id' => 'audit-help-modal', 'class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/view.md'), 'gfm');
yii\bootstrap5\Modal::end();

// the replay player: the Replay tab is loaded later, so the script is always on the page
\app\assets\AuditAsset::register($this);
// the users that are not admins only look at the session and ask an LLM to judge it
$isAdmin = Yii::$app->user->identity->isAdmin;
$badge = $model->verdict === 'LIKELY-AGENT' ? 'danger' : (strpos((string)$model->verdict, 'REVIEW') === 0 ? 'warning text-dark' : 'success');
?>
<div class="audit-view">
  <h1><?= Html::encode($this->title) ?>
    <?php if ($model->verdict !== null) : ?>
      <span class="badge bg-<?= $badge ?>"><?= Html::encode($model->verdict) ?></span>
      <span class="badge bg-secondary"<?= $model->evidenceTypes === null ? '' : ' title="' . $model->evidenceTypes . ' type' . ($model->evidenceTypes === 1 ? '' : 's') . ' of evidence"' ?>>score <?= (int)$model->score ?></span>
    <?php endif; ?>
  </h1>

  <p>
    <?= $this->render('_player_target', ['model' => $model, 'headshot' => $headshot, 'writeups' => $writeups, 'activated' => $activated]) ?>
    &middot; <?= Html::encode($model->started_at ?? '?') ?> to <?= Html::encode($model->ended_at ?? '?') ?>
    &middot; bundle version <?= Html::encode($model->bundle_version) ?>
    &middot; analyzed <?= Html::encode($model->analyzed_at ?? 'not yet') ?>
    <?php if ($isAdmin && $pair !== null) : ?>
      &middot; <?= Html::a('Merged with its ' . ((int)$pair->sessions - 1) . ' other session(s)', ['pair', 'id' => $pair->id]) ?>
    <?php endif; ?>
  </p>

  <?= $this->render('_not_found', ['model' => $model, 'headshot' => $headshot]) ?>

  <?= $this->render('_older_recordings', ['model' => $model]) ?>

  <?php if ($isAdmin) : ?>
  <div class="row">
    <div class="col-auto">
      <?= Html::beginForm(['review', 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
      <div class="col-auto"><?= Html::dropDownList('review_status', $model->review_status, AuditSession::REVIEW_STATUSES, ['class' => 'form-select']) ?></div>
      <div class="col-auto"><?= Html::submitButton('Save review status', ['class' => 'btn btn-primary']) ?></div>
      <?= Html::endForm() ?>
    </div>
    <div class="col-auto">
      <?= Html::beginForm(['verdict', 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
      <div class="col-auto"><?= Html::dropDownList('verdict', $model->verdict, AuditSession::VERDICTS, ['class' => 'form-select', 'prompt' => '-']) ?></div>
      <div class="col-auto"><?= Html::submitButton('Change verdict', ['class' => 'btn btn-primary']) ?></div>
      <?= Html::endForm() ?>
    </div>
    <div class="col-auto">
      <?= Html::beginForm(['delete', 'id' => $model->id], 'post', ['class' => 'mb-3']) ?>
      <?= Html::hiddenInput('back', 'index') ?>
      <?= Html::submitButton('Delete from the database', ['class' => 'btn btn-danger', 'data-confirm' => 'Delete this session from the database? The bundle files are kept and it will not be imported again.']) ?>
      <?= Html::endForm() ?>
    </div>
  </div>
  <?php endif; ?>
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
        'label' => 'Evidence',
        'linkOptions' => ['data-url' => Url::to(['evidence', 'id' => $model->id])],
        'options' => ['id' => 'evidence-tab'],
        // loaded with the page, so the session opens on it
        'content' => $this->render('_evidence_tab', ['model' => $model]),
        'active' => true,
      ],
      [
        'label' => 'Analyzer features',
        'linkOptions' => ['data-url' => Url::to(['features', 'id' => $model->id])],
        'options' => ['id' => 'features-tab'],
        'active' => false,
      ],
      [
        'label' => 'Session story',
        'linkOptions' => ['data-url' => Url::to(['story', 'id' => $model->id])],
        'options' => ['id' => 'story-tab'],
        'active' => false,
      ],
      [
        'label' => 'Session summary',
        'linkOptions' => ['data-url' => Url::to(['summary', 'id' => $model->id])],
        'options' => ['id' => 'summary-tab'],
        'active' => false,
      ],
      // only a session that has no player or no target needs to be attached
      !$isAdmin || ($model->player_id !== null && $model->target_id !== null) ? null : [
        'label' => 'Attach session',
        'linkOptions' => ['data-url' => Url::to(['attach-player-tab', 'id' => $model->id])],
        'options' => ['id' => 'attach-player-tab'],
        'active' => false,
      ],
      [
        'label' => 'Commands',
        'linkOptions' => ['data-url' => Url::to(['commands', 'id' => $model->id])],
        'options' => ['id' => 'commands-tab'],
        'active' => false,
      ],
      [
        'label' => 'Timeline',
        'linkOptions' => ['data-url' => Url::to(['timeline', 'id' => $model->id])],
        'options' => ['id' => 'timeline-tab'],
        'active' => false,
      ],
      [
        'label' => 'Traffic',
        'linkOptions' => ['data-url' => Url::to(['traffic', 'id' => $model->id])],
        'options' => ['id' => 'traffic-tab'],
        'active' => false,
      ],
      [
        'label' => 'Replay',
        'linkOptions' => ['data-url' => Url::to(['replay', 'id' => $model->id])],
        'options' => ['id' => 'replay-tab'],
        'active' => false,
      ],
      // only when there is a provider to ask
      !LlmProvider::options() ? null : [
        'label' => 'LLM judgement',
        'linkOptions' => ['data-url' => Url::to(['/llm/audit-judgement/index', 'id' => $model->id])],
        'options' => ['id' => 'llm-judgement-tab'],
        'active' => false,
      ],
      !$isAdmin ? null : [
        'label' => 'Add abuser entry',
        'linkOptions' => ['data-url' => Url::to(['abuser', 'id' => $model->id])],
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