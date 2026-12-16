<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $groups group number => name */
/** @var string|null $group the selected group */
/** @var string|null $from */
/** @var string|null $to */
/** @var string|null $sort column the report is ordered by */
/** @var string|null $dir asc or desc */
/** @var array|null $report the report of the selected group */
/** @var array $difficulties */

$this->title = Yii::t('app', 'Group Report');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales Dashboard'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> ' . Html::encode($this->title) . ' Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/report.md'), 'gfm');
yii\bootstrap5\Modal::end();

$items = [];
foreach ($groups as $number => $name) {
  $items[$number] = $number . ': ' . $name;
}
?>
<div class="group-report">
  <h1><?= Html::encode($this->title) ?></h1>
  <?= Html::beginForm(['report'], 'get', ['class' => 'mb-3']) ?>
    <?= Html::dropDownList('group', $group, $items, ['prompt' => Yii::t('app', 'Group'), 'class' => 'form-select d-inline-block w-auto']) ?>
    <?= Html::input('date', 'from', $from, ['class' => 'form-control d-inline-block w-auto', 'title' => Yii::t('app', 'From')]) ?>
    <?= Html::input('date', 'to', $to, ['class' => 'form-control d-inline-block w-auto', 'title' => Yii::t('app', 'To')]) ?>
    <?= Html::submitButton(Yii::t('app', 'Show'), ['class' => 'btn btn-primary']) ?>
    <?php if ($report !== null): ?>
      <?= Html::a(Yii::t('app', 'Download CSV'), ['download', 'group' => $group, 'from' => $from, 'to' => $to, 'sort' => $sort, 'dir' => $dir], ['class' => 'btn btn-warning']) ?>
    <?php endif; ?>
  <?= Html::endForm() ?>
  <?php if ($report !== null): ?>
    <p>
      <b><?= Html::encode($report['group'] . ': ' . $report['name']) ?></b>,
      <?= Html::encode($report['from'] . ' - ' . $report['to']) ?>:
      <?= count($report['rows']) ?> <?= Yii::t('app', 'active players') ?>,
      <?= count($report['never']) ?> <?= Yii::t('app', 'without a VPN connection in the period') ?>
    </p>
    <?php if ($report['limit'] !== null): ?>
      <p>
        <?= Yii::t('app', 'Product') ?>: <?= Html::encode($report['limit']['product_name'] ?: $report['limit']['product_id']) ?>,
        <?= Yii::t('app', 'player limit') ?>: <?= (int) $report['limit']['max_players'] ?>
        (<?= Yii::t('app', '{n} of {max} used', ['n' => $report['limit']['players_used'], 'max' => (int) $report['limit']['max_players']]) ?>),
        <?= Yii::t('app', 'license ends') ?>: <?= Html::encode($report['limit']['ends_at'] ?: Yii::t('app', 'no end date')) ?>
      </p>
    <?php endif; ?>
    <table class="table table-striped table-sm">
      <thead>
        <tr>
          <?php foreach (\app\modules\sales\controllers\GroupReportController::sortColumns() as $key => $label): ?>
            <?php $next = ($sort === $key && $dir === 'desc') ? 'asc' : 'desc'; ?>
            <th class="<?= $key === 'username' ? '' : 'text-right' ?>">
              <?= Html::a(Html::encode(Yii::t('app', $label)) . ($sort === $key ? ($dir === 'asc' ? ' &uarr;' : ' &darr;') : ''), ['report', 'group' => $group, 'from' => $from, 'to' => $to, 'sort' => $key, 'dir' => $next], ['encode' => false]) ?>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($report['rows'] as $row): ?>
          <tr>
            <td><?= $row['profile_id'] === null ? Html::encode($row['username']) : Html::a(Html::encode($row['username']), ['/frontend/profile/view-full', 'id' => $row['profile_id']], ['data-pjax' => '0']) ?></td>
            <td class="text-right"><?= $row['points'] ?></td>
            <td class="text-right"><?= $row['solved'] ?></td>
            <td class="text-right"><?= Html::encode($row['first_solve']) ?></td>
            <td class="text-right"><?= Html::encode($row['last_solve']) ?></td>
            <?php foreach (array_keys($difficulties) as $d): ?>
              <td class="text-right"><?= $row['d' . $d] ?></td>
            <?php endforeach; ?>
            <td class="text-right"><?= $row['vpn_days'] ?></td>
            <td class="text-right"><?= Html::encode($row['last_vpn']) ?></td>
            <td class="text-right"><?= Html::encode($row['last_activity']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
