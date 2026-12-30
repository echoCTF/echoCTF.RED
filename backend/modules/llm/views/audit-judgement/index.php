<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
/* @var $action string the action of the Judge button */
/* @var $providers string[] id => name of the enabled providers */
/* @var $queued app\modules\llm\models\LlmProvider|null the provider that is asked next */
/* @var $judgements app\modules\llm\models\AuditSessionJudgement[] newest first */
$badges = ['agent' => 'danger', 'human' => 'success'];
?>
<div class="pt-3">
<?= Html::beginForm(['/llm/audit-judgement/' . $action, 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
<div class="col-auto"><?= Html::dropDownList('provider_id', null, $providers, ['class' => 'form-select', 'aria-label' => 'LLM provider']) ?></div>
<div class="col-auto"><?= Html::submitButton('Judge', ['class' => 'btn btn-primary']) ?></div>
<?= Html::endForm() ?>
<?php if ($queued !== null) : ?>
  <p>Queued for <?= Html::encode($queued->name . ' (' . $queued->model . ')') ?>.</p>
<?php elseif (!$judgements) : ?>
  <p class="text-muted">Not judged yet.</p>
<?php endif; ?>
<?php foreach ($judgements as $j) : ?>
  <div class="card mb-3">
    <div class="card-header">
      <span class="badge bg-<?= $j->verdict === null ? 'warning text-dark' : $badges[$j->verdict] ?? 'secondary' ?>"><?= Html::encode($j->verdict ?? 'failed') ?></span>
      <?= Html::encode($j->provider_name . ' (' . $j->model . ')') ?> &middot; <?= Html::encode($j->created_at) ?>
    </div>
    <div class="card-body" style="white-space:pre-wrap;overflow-wrap:anywhere"><?= Html::encode($j->reasoning ?? $j->error) ?></div>
  </div>
<?php endforeach; ?>
</div>
