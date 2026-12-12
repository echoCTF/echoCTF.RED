<?php

use yii\helpers\Html;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditSessionDeletedSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Purged Audit Sessions';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Purged Audit Sessions Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="audit-deleted-index">
  <h1><?= Html::encode($this->title) ?></h1>
  <p>
    <?= Html::a('Add a bundle', ['create'], ['class' => 'btn btn-success']) ?>
  </p>
  <?php $total = $dataProvider->getTotalCount(); ?>
  <?= Html::beginForm(['delete-matching'], 'post', ['class' => 'mb-3']) ?>
  <?= Html::hiddenInput('AuditSessionDeletedSearch[bundle]', (string)$searchModel->bundle) ?>
  <?= Html::hiddenInput('AuditSessionDeletedSearch[deleted_at]', (string)$searchModel->deleted_at) ?>
  <?= Html::submitButton('Remove the ' . (int)$total . ' entries matching the filters', [
    'class' => 'btn btn-danger',
    'disabled' => $total === 0,
    'data-confirm' => 'Remove ' . (int)$total . ' entries? audit/import will import their bundles again.',
  ]) ?>
  <?= Html::endForm() ?>
  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'bundle',
      'deleted_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'urlCreator' => function ($action, $m) {
          return [$action, 'bundle' => $m->bundle];
        },
        'buttons' => [
          'delete' => function ($url, $m) {
            return Html::a('<i class="bi bi-trash"></i>', $url, [
              'title' => 'Remove the entry, the bundle is imported again',
              'aria-label' => 'Remove the entry',
              'data-method' => 'post',
              'data-confirm' => 'Remove this entry? audit/import will import the bundle again.',
            ]);
          },
        ],
      ],
    ],
  ]) ?>
</div>
