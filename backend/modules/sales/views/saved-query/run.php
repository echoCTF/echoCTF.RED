<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $id */
/** @var array $query title, description and sql */
/** @var int $total rows returned */
/** @var array $rows the rows to show */
/** @var bool $hasRange true when the query uses the placeholders :start and :end */
/** @var string|null $start Y-m-d */
/** @var string|null $end Y-m-d, not included */
/** @var array|null $chartColumns the label column and the value columns of the chart */
/** @var array $charts the charts, see QueryChart::charts() */
/** @var string|null $y the value column of a bar chart */

$this->title = $id . ': ' . $query['title'];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales Dashboard'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Saved Queries'), 'url' => ['list']];
$this->params['breadcrumbs'][] = $id;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/run.md'), 'gfm');
yii\bootstrap5\Modal::end();
$range = $hasRange ? ['start' => $start, 'end' => $end] : [];
?>
<style>
  .saved-query-run { --s1: #257de0; --s2: #f47230; --s3: #00b894; --s4: #f2a600; --s5: #ee7fac; --s6: #008a17; --s7: #6a4ce2; --s8: #ec4647; --surface: #fff; --muted: #666; }
  @media (prefers-color-scheme: dark) { .saved-query-run { --s1: #338ced; --s2: #e76624; --s3: #00a888; --s4: #d28e05; --s5: #e24d8b; --s6: #0aac23; --s7: #9887ef; --s8: #eb6263; --surface: #191919; --muted: #9c9c9c; } }
  [data-bs-theme="dark"] .saved-query-run { --s1: #338ced; --s2: #e76624; --s3: #00a888; --s4: #d28e05; --s5: #e24d8b; --s6: #0aac23; --s7: #9887ef; --s8: #eb6263; --surface: #191919; --muted: #9c9c9c; }
  [data-bs-theme="light"] .saved-query-run { --s1: #257de0; --s2: #f47230; --s3: #00b894; --s4: #f2a600; --s5: #ee7fac; --s6: #008a17; --s7: #6a4ce2; --s8: #ec4647; --surface: #fff; --muted: #666; }
  .query-chart { width: 100%; height: auto; max-width: 900px; }
  .query-chart .grid { stroke: var(--muted); stroke-opacity: .25; stroke-width: 1; }
  .query-chart .axis { fill: var(--muted); font-size: 12px; }
  .query-chart .line { stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }
  .query-chart .dot { stroke: var(--surface); stroke-width: 2; }
  .query-chart .hit { fill: transparent; }
  .query-chart .hit:hover { fill: var(--muted); fill-opacity: .25; }
  .query-chart .bar:hover { opacity: .8; }
  .query-chart .line.s1 { stroke: var(--s1); } .query-chart .dot.s1, .query-chart .bar.s1 { fill: var(--s1); }
  .query-chart .line.s2 { stroke: var(--s2); } .query-chart .dot.s2 { fill: var(--s2); }
  .query-chart .line.s3 { stroke: var(--s3); } .query-chart .dot.s3 { fill: var(--s3); }
  .query-chart .line.s4 { stroke: var(--s4); } .query-chart .dot.s4 { fill: var(--s4); }
  .query-chart .line.s5 { stroke: var(--s5); } .query-chart .dot.s5 { fill: var(--s5); }
  .query-chart .line.s6 { stroke: var(--s6); } .query-chart .dot.s6 { fill: var(--s6); }
  .query-chart .line.s7 { stroke: var(--s7); } .query-chart .dot.s7 { fill: var(--s7); }
  .query-chart .line.s8 { stroke: var(--s8); } .query-chart .dot.s8 { fill: var(--s8); }
  .query-legend span { display: inline-block; margin-right: 1rem; }
  .query-legend i { display: inline-block; width: 14px; height: 4px; border-radius: 2px; margin-right: 6px; vertical-align: middle; }
</style>
<div class="saved-query-run">
  <h1><?= Html::encode($this->title) ?></h1>
  <p><?= Html::encode($query['description']) ?></p>
  <p>
    <?= Html::a(Yii::t('app', 'Download CSV'), array_merge(['download', 'id' => $id], $range), ['class' => 'btn btn-warning']) ?>
    <?= $total ?> <?= Yii::t('app', 'rows') ?>
    <?php if ($total > count($rows)): ?>
      (<?= Yii::t('app', 'showing the first {n}', ['n' => count($rows)]) ?>)
    <?php endif; ?>
  </p>
  <?php if ($hasRange): ?>
    <?= Html::beginForm(['run', 'id' => $id], 'get', ['class' => 'row g-2 align-items-end mb-3']) ?>
      <div class="col-auto">
        <?= Html::label(Yii::t('app', 'Start'), 'range-start', ['class' => 'form-label']) ?>
        <?= Html::input('date', 'start', $start, ['id' => 'range-start', 'class' => 'form-control', 'required' => true]) ?>
      </div>
      <div class="col-auto">
        <?= Html::label(Yii::t('app', 'End (not included)'), 'range-end', ['class' => 'form-label']) ?>
        <?= Html::input('date', 'end', $end, ['id' => 'range-end', 'class' => 'form-control', 'required' => true]) ?>
      </div>
      <div class="col-auto">
        <?= Html::submitButton(Yii::t('app', 'Apply'), ['class' => 'btn btn-primary']) ?>
        <?= Html::a(Yii::t('app', 'Default range'), ['run', 'id' => $id], ['class' => 'btn btn-outline-secondary']) ?>
      </div>
    <?= Html::endForm() ?>
  <?php endif; ?>
  <?php foreach ($charts as $chart): ?>
    <?php if ($chart['type'] === 'bar' && count($chartColumns['values']) > 1): ?>
      <p>
        <?php foreach ($chartColumns['values'] as $column): ?>
          <?= Html::a(Html::encode($column), array_merge(['run', 'id' => $id, 'y' => $column], $range), ['class' => 'btn btn-sm ' . ($y === $column ? 'btn-primary' : 'btn-outline-primary')]) ?>
        <?php endforeach; ?>
      </p>
    <?php elseif ($chart['type'] === 'line'): ?>
      <div class="query-legend mb-1">
        <?php foreach ($chart['series'] as $column => $color): ?>
          <span><i style="background: var(--s<?= (int) $color ?>)"></i><?= Html::encode($column) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div class="mb-3"><?= $chart['svg'] ?></div>
    <?php if ($chart['omitted']): ?>
      <p class="text-muted small"><?= Yii::t('app', 'Not drawn, the chart shows {n} lines at most: {columns}', ['n' => \app\modules\sales\components\QueryChart::MAX_SERIES, 'columns' => Html::encode(implode(', ', $chart['omitted']))]) ?></p>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if ($rows): ?>
    <table class="table table-striped table-sm">
      <thead>
        <tr>
          <?php foreach (array_keys($rows[0]) as $column): ?>
            <th><?= Html::encode($column) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <?php foreach ($row as $value): ?>
              <td><?= Html::encode($value) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <details>
    <summary><?= Yii::t('app', 'SQL') ?></summary>
    <pre><?= Html::encode($query['sql']) ?></pre>
  </details>
</div>
