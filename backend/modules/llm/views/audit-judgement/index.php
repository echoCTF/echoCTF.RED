<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $providers string[] id => name of the enabled providers */
/* @var $judgements app\modules\llm\models\AuditSessionJudgement[] newest first */
$badges = ['agent' => 'danger', 'human' => 'success'];
?>
<div class="pt-3">
<?= Html::beginForm(['/llm/audit-judgement/judge', 'id' => $model->id], 'post', ['class' => 'row g-2 mb-3']) ?>
<div class="col-auto"><?= Html::dropDownList('provider_id', null, $providers, ['class' => 'form-select', 'aria-label' => 'LLM provider']) ?></div>
<div class="col-auto"><?= Html::submitButton('Judge', ['class' => 'btn btn-primary']) ?></div>
<?= Html::endForm() ?>
<?php if (!$judgements) : ?>
  <p class="text-muted">Not judged yet.</p>
<?php endif; ?>
<?php foreach ($judgements as $j) : ?>
  <div class="card mb-3">
    <div class="card-header">
      <span class="badge bg-<?= $badges[$j->verdict] ?? 'secondary' ?>"><?= Html::encode($j->verdict) ?></span>
      <?= Html::encode($j->provider_name . ' (' . $j->model . ')') ?> &middot; <?= Html::encode($j->created_at) ?>
    </div>
    <div class="card-body" style="white-space:pre-wrap;overflow-wrap:anywhere"><?= Html::encode($j->reasoning) ?></div>
  </div>
<?php endforeach; ?>
</div>
