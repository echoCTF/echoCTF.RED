<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use app\widgets\ProfileLink;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditReviewSearch;

/* @var $this yii\web\View */
/* @var $searchModel app\modules\moderation\models\AuditReviewSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Audit Review';
$this->params['breadcrumbs'][] = ['label' => 'Moderation'];
$this->params['breadcrumbs'][] = ['label' => $this->title, 'url' => ['index']];
yii\bootstrap5\Modal::begin([
  'title' => '<h2><i class="bi bi-info-circle-fill"></i> Audit Review Help</h2>',
  'toggleButton' => ['label' => '<i class="bi bi-info-circle-fill"></i> Help', 'class' => 'btn btn-info'],
  'options' => ['class' => 'modal-lg'],
]);
echo yii\helpers\Markdown::process($this->render('help/index.md'), 'gfm');
yii\bootstrap5\Modal::end();

$filters = [];
foreach (['command', 'id', 'player_id', 'target_id', 'username', 'target_name', 'sessions', 'score', 'verdict', 'evidence_types', 'headshot', 'review_status', 'started_at', 'ended_at', 'analyzed_at', 'lifetime'] as $f) {
  $filters['AuditReviewSearch[' . $f . ']'] = (string)$searchModel->$f;
}
$total = (int)$dataProvider->getTotalCount();
?>
<div class="audit-review">
  <h1><?= Html::encode($this->title) ?></h1>
  <p><?= Html::a('<i class="bi bi-play-fill"></i> Start review', ['next'], ['class' => 'btn btn-primary']) ?></p>

  <div class="input-group mb-2 w-auto">
    <?= Html::activeTextInput($searchModel, 'command', ['id' => 'audit-command-search', 'class' => 'form-control flex-grow-0 w-auto', 'size' => 40, 'placeholder' => 'Command contains', 'aria-label' => 'Command contains']) ?>
    <?= Html::button('<i class="bi bi-search"></i> Search', ['id' => 'audit-command-button', 'class' => 'btn btn-primary']) ?>
  </div>
  <?php $this->registerJs("jQuery('#audit-command-button').on('click', function () { jQuery('#audit-command-grid').yiiGridView('applyFilter'); });"); ?>
  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'filterSelector' => '#audit-command-search',
    'options' => ['class' => 'grid-view', 'id' => 'audit-command-grid'],
    'columns' => [
      ['attribute' => 'id', 'headerOptions' => ['style' => 'width:70px']],
      [
        'attribute' => 'username',
        'label' => 'Player',
        'format' => 'raw',
        'value' => function ($m) {
          return ProfileLink::widget(['player_id' => $m->player_id, 'username' => $m->player->username ?? '', 'actions' => false]);
        },
      ],
      ['class' => 'app\components\columns\TargetColumn'],
      [
        'attribute' => 'headshot',
        'filter' => ['1' => 'yes', '0' => 'no'],
        'value' => function ($m) {
          return $m->headshot ? 'yes' : 'no';
        },
      ],
      'score',
      ['attribute' => 'verdict', 'filter' => [AuditReviewSearch::NOT_OK => 'Not OK'] + AuditSession::VERDICTS],
      'evidence_types',
      ['attribute' => 'sessions', 'label' => 'Bundles'],
      [
        'attribute' => 'lifetime',
        'format' => 'raw',
        'value' => function ($m) {
          $s = $m->lifetime;
          return $s === null ? '' : Html::tag('abbr', (int)$s, ['title' => Yii::$app->formatter->asDuration((int)$s)]);
        },
      ],
      [
        'attribute' => 'review_status',
        'filter' => AuditSession::REVIEW_STATUSES,
        'value' => function ($m) {
          return AuditSession::REVIEW_STATUSES[$m->review_status] ?? $m->review_status;
        },
      ],
      'started_at',
      'ended_at',
      'analyzed_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'template' => '{view}',
        'urlCreator' => function ($action, $model, $key, $index) {
          return Url::to(['audit/pair', 'id' => $model->id, 'review' => 1]);
        },
        'header' => Html::a('<i class="bi bi-trash-fill"></i>', ['delete-filtered'], [
          'title' => 'Mass Delete from the database',
          'aria-label' => 'Mass Delete from the database',
          'data' => [
            'method' => 'post',
            'params' => $filters,
            'confirm' => 'Delete the ' . $total . ' currently filtered merged session(s) from the database?',
          ],
        ]),
      ],
    ],
  ]); ?>
</div>
