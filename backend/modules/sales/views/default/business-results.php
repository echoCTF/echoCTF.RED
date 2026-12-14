<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $months the last 12 months as Y-m, newest first */
/** @var array $data counts per metric and Y-m */
/** @var int|null $year the selected year, null for the last 12 months */
/** @var array $years the years that can be selected */

$this->title = Yii::t('app', 'Business Results');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales Dashboard'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/business-results.md'), 'gfm');
yii\bootstrap5\Modal::end();

$metrics = [
  'vpn' => Yii::t('app', 'VPN connected players'),
  'registrations' => Yii::t('app', 'Registrations'),
  'paying' => Yii::t('app', 'Paying players'),
];

$cell = function ($now, $before) {
  $change = $before > 0 ? sprintf('%+.0f%%', ($now - $before) * 100 / $before) : '-';
  return '<td class="text-right">' . $now . '</td><td class="text-right text-muted">' . $before . '</td><td class="text-right">' . $change . '</td>';
};
?>
<div class="business-results">
  <h1><?= Html::encode($this->title) ?></h1>
  <?= Html::beginForm(['business-results'], 'get', ['class' => 'mb-3']) ?>
    <?= Html::dropDownList('year', $year, $years, ['prompt' => Yii::t('app', 'Last 12 months'), 'class' => 'form-select d-inline-block w-auto']) ?>
    <?= Html::submitButton(Yii::t('app', 'Show'), ['class' => 'btn btn-primary']) ?>
    <?= Html::a(Yii::t('app', 'Export CSV'), ['export-business-results', 'year' => $year], ['class' => 'btn btn-warning']) ?>
  <?= Html::endForm() ?>
  <table class="table table-striped table-sm">
    <thead>
      <tr>
        <th rowspan="2"><?= Yii::t('app', 'Month') ?></th>
        <?php foreach ($metrics as $label): ?>
          <th colspan="3" class="text-center"><?= Html::encode($label) ?></th>
        <?php endforeach; ?>
      </tr>
      <tr>
        <?php foreach ($metrics as $label): ?>
          <th class="text-right"><?= Yii::t('app', 'This year') ?></th>
          <th class="text-right"><?= Yii::t('app', 'Last year') ?></th>
          <th class="text-right"><?= Yii::t('app', 'Change') ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($months as $month): ?>
        <?php $previous = (intval(substr($month, 0, 4)) - 1) . substr($month, 4); ?>
        <tr>
          <td><?= Html::encode($month) ?></td>
          <?php foreach ($metrics as $key => $label): ?>
            <?= $cell($data[$key][$month] ?? 0, $data[$key][$previous] ?? 0) ?>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
