<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingInviteSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Grouping Invites');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-invite-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping Invite'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      [
        'attribute' => 'grouping_id',
        'label' => Yii::t('app', 'Grouping'),
        'filter' => \app\modules\frontend\models\Grouping::filterOptions(\app\modules\frontend\models\GroupingInvite::find(), 'grouping_id'),
        'value' => function ($model) {
          return $model->grouping === null ? $model->grouping_id : $model->grouping_id . ': ' . $model->grouping->name;
        },
      ],
      [
        'attribute' => 'token',
        'label' => Yii::t('app', 'Link'),
        'format' => 'raw',
        'value' => function ($model) {
          return Html::textInput('link', $model->link, ['class' => 'form-control', 'readonly' => true, 'onclick' => 'this.select()']);
        },
      ],
      [
        'attribute' => 'single_use',
        'format' => 'boolean',
        'filter' => [1 => Yii::t('app', 'Yes'), 0 => Yii::t('app', 'No')],
      ],
      'uses',
      'created_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'header' => Html::a(
          '<i class="bi bi-trash-fill"></i>',
          ['delete-filtered', $searchModel->formName() => Yii::$app->request->get($searchModel->formName())],
          [
            'title' => Yii::t('app', 'Mass Delete invites'),
            'data-pjax' => '0',
            'data-method' => 'post',
            'data-confirm' => Yii::t('app', 'Are you sure you want to delete the currently filtered invites?'),
          ]
        ),
        'template' => '{update} {delete}',
      ],
    ],
  ]); ?>

</div>
