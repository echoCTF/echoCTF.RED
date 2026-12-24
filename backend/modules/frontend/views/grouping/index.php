<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var yii\data\ActiveDataProvider $requestProvider */

$this->title = Yii::t('app', 'Groupings');
$this->params['breadcrumbs'][] = $this->title;
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> ' . Html::encode($this->title) . ' Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg']
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();
?>
<div class="grouping-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping'), ['create'], ['class' => 'btn btn-success']) ?>
    <?= Html::a(Yii::t('app', 'Import from sysconfig'), ['import'], [
      'class' => 'btn btn-warning',
      'data' => [
        'method' => 'post',
        'confirm' => Yii::t('app', 'Import the groupings of the academic sysconfig keys that are not in the list?'),
      ],
    ]) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      'name',
      'long',
      'short',
      'icon',
      [
        'attribute' => 'owner',
        'label' => Yii::t('app', 'Owner'),
        'format' => 'raw',
        'value' => function ($model) {
          return $model->owner === null ? null : Html::a(Html::encode($model->owner->username), ['/frontend/profile/view-full', 'id' => $model->owner->profile->id]);
        },
      ],
      [
        'attribute' => 'pending_name',
        'label' => Yii::t('app', 'Pending names'),
        'format' => 'raw',
        'value' => function ($model) {
          if ($model->pending_name === null && $model->pending_short === null) {
            return null;
          }
          return Html::encode(trim($model->pending_name . ' / ' . $model->pending_short, ' /')) . ' '
            . Html::a(Yii::t('app', 'Approve'), ['approve-name', 'id' => $model->id], ['class' => 'btn btn-sm btn-success', 'data' => ['method' => 'post', 'params' => ['name' => (string) $model->pending_name, 'short' => (string) $model->pending_short]]]) . ' '
            . Html::a(Yii::t('app', 'Reject'), ['reject-name', 'id' => $model->id], ['class' => 'btn btn-sm btn-danger', 'data-method' => 'post']);
        },
      ],
      [
        'class' => 'yii\grid\ActionColumn',
        'header' => Html::a(
          '<i class="bi bi-trash-fill"></i>',
          ['delete-filtered', $searchModel->formName() => Yii::$app->request->get($searchModel->formName())],
          [
            'title' => Yii::t('app', 'Mass Delete groupings'),
            'data-pjax' => '0',
            'data-method' => 'post',
            'data-confirm' => Yii::t('app', 'Are you sure you want to delete the currently filtered groupings? Their players and teams move to group 0 and their filters, limits, news and invites are deleted.'),
          ]
        ),
        'template' => '{invite} {update} {delete}',
        'visibleButtons' => [
          'invite' => function ($model) {
            return (int) $model->id !== 0;
          },
          'delete' => function ($model) {
            return (int) $model->id !== 0;
          },
        ],
        'buttons' => [
          'invite' => function ($url, $model) {
            return Html::a('<i class="bi bi-envelope-plus"></i>', ['/frontend/grouping-invite/generate', 'grouping_id' => $model->id], ['title' => Yii::t('app', 'Generate invite'), 'data-method' => 'post']);
          },
          'delete' => function ($url, $model) {
            return Html::a('<i class="bi bi-trash"></i>', ['delete', 'id' => $model->id], [
              'title' => Yii::t('app', 'Delete'),
              'data' => ['method' => 'post', 'confirm' => Yii::t('app', 'Delete this grouping? Its players and teams move to group 0 and its filters, limit and news are deleted.')],
            ]);
          },
        ],
      ],
    ],
  ]); ?>

  <h2><?= Yii::t('app', 'Pending filter requests') ?></h2>
  <?= GridView::widget([
    'dataProvider' => $requestProvider,
    'columns' => [
      'grouping_id',
      'filter',
      'value',
      'created_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{approve} {reject}',
        'buttons' => [
          'approve' => function ($url, $model) {
            return Html::a(Yii::t('app', 'Approve'), ['approve-filter', 'id' => $model->id], ['class' => 'btn btn-sm btn-success', 'data-method' => 'post']);
          },
          'reject' => function ($url, $model) {
            return Html::a(Yii::t('app', 'Reject'), ['reject-filter', 'id' => $model->id], ['class' => 'btn btn-sm btn-danger', 'data-method' => 'post']);
          },
        ],
      ],
    ],
  ]); ?>

</div>
