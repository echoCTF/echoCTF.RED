<?php

use yii\helpers\Html;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditMatch;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditMatchSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Matches';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Matches Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();

$filters = [];
foreach (['id', 'kind', 'username', 'username_b', 'target_name', 'shared', 'overlap', 'nbundles', 'review_status', 'updated_at'] as $f) {
  $filters['AuditMatchSearch[' . $f . ']'] = (string)$searchModel->$f;
}
$total = (int)$dataProvider->getTotalCount();

$player = function ($attribute, $label, $relation, $id) {
  return [
    'attribute' => $attribute,
    'label' => $label,
    'format' => 'raw',
    'value' => function ($m) use ($relation, $id) {
      return $m->$relation === null ? '' : ProfileLink::widget(['player_id' => $m->$id, 'username' => $m->$relation->username, 'actions' => false]);
    },
  ];
};
?>
<div class="audit-match">
  <h1><?= Html::encode($this->title) ?></h1>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      ['attribute' => 'id', 'headerOptions' => ['style' => 'width:70px']],
      [
        'attribute' => 'kind',
        'filter' => AuditMatch::KINDS,
        'value' => function ($m) {
          return AuditMatch::KINDS[$m->kind] ?? $m->kind;
        },
      ],
      $player('username', 'Player', 'player', 'player_id'),
      $player('username_b', 'Other player', 'playerB', 'player_b_id'),
      ['class' => 'app\components\columns\TargetColumn'],
      ['attribute' => 'shared', 'label' => 'Shared commands'],
      ['attribute' => 'overlap', 'label' => 'Overlap %'],
      ['attribute' => 'nbundles', 'label' => 'Bundles'],
      [
        'attribute' => 'review_status',
        'filter' => AuditMatch::REVIEW_STATUSES,
        'value' => function ($m) {
          return AuditMatch::REVIEW_STATUSES[$m->review_status] ?? $m->review_status;
        },
      ],
      ['attribute' => 'updated_at', 'label' => 'Last changed'],
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view}',
        'header' => Html::a('<i class="bi bi-trash-fill"></i>', ['delete-filtered'], [
          'title' => 'Mass Delete from the database',
          'aria-label' => 'Mass Delete from the database',
          'data' => [
            'method' => 'post',
            'params' => $filters,
            'confirm' => 'Delete the ' . $total . ' currently filtered match(es) from the database?',
          ],
        ]),
      ],
    ],
  ]); ?>
</div>
