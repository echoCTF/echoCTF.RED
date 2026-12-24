<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\modules\frontend\models\GroupingInviteUseSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Grouping Invite Uses');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grouping-invite-use-index">

  <h1><?= Html::encode($this->title) ?></h1>

  <p>
    <?= Html::a(Yii::t('app', 'Create Grouping Invite Use'), ['create'], ['class' => 'btn btn-success']) ?>
  </p>

  <?= GridView::widget([
    'dataProvider' => $dataProvider,
    'filterModel' => $searchModel,
    'columns' => [
      'id',
      'invite_id',
      [
        'attribute' => 'grouping_id',
        'label' => Yii::t('app', 'Grouping'),
        'filter' => \yii\helpers\ArrayHelper::map(
          \app\modules\frontend\models\Grouping::find()
            ->where(['id' => \app\modules\frontend\models\GroupingInviteUse::find()->joinWith(['invite'], false)->select('grouping_invite.grouping_id')])
            ->orderBy(['name' => SORT_ASC])->all(),
          'id',
          function ($model) {
            return $model->id . ': ' . $model->name;
          }
        ),
        'value' => function ($model) {
          if ($model->invite === null) {
            return null;
          }
          return $model->invite->grouping === null ? $model->invite->grouping_id : $model->invite->grouping_id . ': ' . $model->invite->grouping->name;
        },
      ],
      [
        'attribute' => 'player',
        'label' => Yii::t('app', 'Player'),
        'format' => 'raw',
        'value' => function ($model) {
          return $model->player === null ? $model->player_id : Html::a(Html::encode($model->player->username), ['/frontend/profile/view-full', 'id' => $model->player->profile->id]);
        },
      ],
      'used_at',
      [
        'class' => 'yii\grid\ActionColumn',
        'header' => Html::a(
          '<i class="bi bi-trash-fill"></i>',
          ['delete-filtered', $searchModel->formName() => Yii::$app->request->get($searchModel->formName())],
          [
            'title' => Yii::t('app', 'Mass Delete invite uses'),
            'data-pjax' => '0',
            'data-method' => 'post',
            'data-confirm' => Yii::t('app', 'Are you sure you want to delete the currently filtered invite uses?'),
          ]
        ),
        'template' => '{update} {delete}',
      ],
    ],
  ]); ?>

</div>
