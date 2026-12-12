<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession */
/* @var $min int a command is listed when it ran more than this many times */
/* @var $repeated int[] command line => number of runs */

$this->title = 'Repeated commands of ' . $model->bundle;
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => 'Audit Sessions', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->bundle, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Repeated commands';
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Repeated Commands Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/repeated.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-repeated">
  <h1><?= Html::encode($this->title) ?></h1>
  <p>
    Commands that ran more than <?= (int)$min ?> times in this session and that the target does not ignore yet.
    The picked ones are added to the ignore list of the target as exact entries. The sessions of the target change
    when they are imported again with <code>--force=1</code>.
  </p>
  <?= Html::beginForm(['repeated'], 'get', ['class' => 'row g-2 align-items-center mb-3']) ?>
  <?= Html::hiddenInput('id', $model->id) ?>
  <div class="col-auto"><label for="repeated-min">More than</label></div>
  <div class="col-auto"><?= Html::input('number', 'min', $min, ['id' => 'repeated-min', 'class' => 'form-control form-control-sm', 'min' => 1, 'style' => 'width:6em']) ?></div>
  <div class="col-auto">times</div>
  <div class="col-auto"><?= Html::submitButton('Show', ['class' => 'btn btn-sm btn-secondary']) ?></div>
  <?= Html::endForm() ?>
  <?php if (!$repeated) : ?>
    <p class="text-muted">No command ran more than <?= (int)$min ?> times.</p>
  <?php else : ?>
    <?= Html::beginForm(['repeated-add', 'id' => $model->id], 'post') ?>
    <?= Html::hiddenInput('min', $min) ?>
    <table class="table table-sm table-striped font-monospace">
      <thead>
        <tr>
          <th style="width:40px"><?= Html::checkbox('', false, ['id' => 'repeated-all', 'title' => 'Pick all']) ?></th>
          <th style="width:80px">Runs</th>
          <th>Command</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($repeated as $cmd => $n) : ?>
          <tr>
            <td><?= Html::checkbox('cmds[]', false, ['value' => (string)$cmd, 'class' => 'repeated-pick']) ?></td>
            <td><?= (int)$n ?></td>
            <td style="overflow-wrap:anywhere"><?= Html::encode((string)$cmd) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?= Html::submitButton('Add the picked to the ignore list', ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Back to the session', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
    <?= Html::endForm() ?>
    <?php $this->registerJs("document.getElementById('repeated-all').addEventListener('change', function (e) { document.querySelectorAll('.repeated-pick').forEach(function (c) { c.checked = e.target.checked; }); });") ?>
  <?php endif; ?>
</div>
