<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $queries id => [group, title, description, sql], in page order */

$this->title = Yii::t('app', 'Saved Queries');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Sales Dashboard'), 'url' => ['/sales/default/index']];
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
    'title' => '<h2><i class="bi bi-info-circle-fill"></i> '.Html::encode($this->title).' Help</h2>',
    'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options'=>['class'=>'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/list.md'), 'gfm');
yii\bootstrap5\Modal::end();

// group the queries under their group, in the order the groups first appear
$grouped = [];
foreach ($queries as $id => $query) {
  $grouped[$query['group']][$id] = $query;
}
?>
<div class="saved-query-list">
  <h1><?= Html::encode($this->title) ?></h1>
  <p>
    <?= Html::a(Yii::t('app', 'Add Query'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>
  <?php foreach ($grouped as $group => $items): ?>
    <h2 class="h4 mt-4"><?= Html::encode($group) ?></h2>
    <table class="table table-striped table-sm">
      <thead>
        <tr>
          <th><?= Yii::t('app', 'ID') ?></th>
          <th><?= Yii::t('app', 'Query') ?></th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $id => $query): ?>
          <tr>
            <td><?= Html::encode($id) ?></td>
            <td>
              <b><?= Html::encode($query['title']) ?></b><br>
              <small class="text-muted"><?= Html::encode($query['description']) ?></small>
            </td>
            <td class="text-nowrap">
              <?= Html::a(Yii::t('app', 'Run'), ['run', 'id' => $id], ['class' => 'btn btn-primary btn-sm']) ?>
              <?= Html::a(Yii::t('app', 'Download CSV'), ['download', 'id' => $id], ['class' => 'btn btn-warning btn-sm']) ?>
              <?= Html::a(Yii::t('app', 'Edit'), ['update', 'id' => $id], ['class' => 'btn btn-secondary btn-sm']) ?>
              <?= Html::a(Yii::t('app', 'Delete'), ['delete', 'id' => $id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => Yii::t('app', 'Delete the query {id}?', ['id' => $id]), 'method' => 'post'],
              ]) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endforeach; ?>
</div>
