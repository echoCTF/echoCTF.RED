<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var string $id */
/** @var array $query title, description and sql */
/** @var int $total rows returned */
/** @var array $rows the rows to show */

$this->title = $id . ': ' . $query['title'];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales Dashboard'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Saved Queries'), 'url' => ['list']];
$this->params['breadcrumbs'][] = $id;
?>
<div class="saved-query-run">
  <h1><?= Html::encode($this->title) ?></h1>
  <p><?= Html::encode($query['description']) ?></p>
  <p>
    <?= Html::a(Yii::t('app', 'Download CSV'), ['download', 'id' => $id], ['class' => 'btn btn-warning']) ?>
    <?= $total ?> <?= Yii::t('app', 'rows') ?>
    <?php if ($total > count($rows)): ?>
      (<?= Yii::t('app', 'showing the first {n}', ['n' => count($rows)]) ?>)
    <?php endif; ?>
  </p>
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
