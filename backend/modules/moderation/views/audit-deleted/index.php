<?php

use yii\helpers\Html;
use yii\grid\GridView;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditSessionDeletedSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Purged Audit Sessions';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
?>
<div class="audit-deleted-index">
  <h1><?= Html::encode($this->title) ?></h1>
  <p>
    <?= Html::a('Add a bundle', ['create'], ['class' => 'btn btn-success']) ?>
  </p>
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
