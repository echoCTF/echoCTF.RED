<?php

use yii\widgets\Pjax;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
?>
<?php Pjax::begin(['id' => 'headshotsPJ', 'enablePushState' => false, 'enableReplaceState' => false,]); ?>
<?= GridView::widget([
  'id' => 'heasthots',
  'dataProvider' => $dataProvider,
  'filterModel' => $searchModel,
  'columns' => [
    'target_id',
    [
      'attribute' => 'name',
      'value' => 'target.name',
    ],
    [
      'attribute' => 'timer',
      'format' => 'html',
      'value' => function ($model) {
        return Html::tag('abbr', Yii::$app->formatter->asDuration($model->timer), ['title' => $model->timer]);
      }
    ],
    'first:boolean',
    'rating',
    [
      'attribute' => 'created_at',
      'format' => 'html',
      'value' => function ($model) {
        return Html::tag('abbr', $model->created_at_ago, ['title' => $model->created_at]);
      }
    ],
    [
      'class' => 'yii\grid\ActionColumn',
      'template' => '{delete} {zero} {unzero}',
      'urlCreator' => function ($action, $model, $key, $index) {
        return Url::to(['/activity/headshot/' . $action, 'player_id' => $model->player_id, 'target_id' => $model->target_id]);
      },

      'header' => Html::a(
        '<i class="fab fa-creative-commons-zero"></i>',
        ['/activity/headshot/zero-filtered'],
        [
          'title' => 'Zero out filtered headshots',
          'data-pjax' => '0',
          'data-method' => 'POST',
          'data' => [
            'method' => 'post',
            'params' => $searchModel->attributes,
            'confirm' => 'Are you sure you want to zero out the filtered headshots?',
          ],
        ]
      ) . ' ' . Html::a(
        '<i class="fas fa-undo"></i>',
        ['/activity/headshot/unzero-filtered'],
        [
          'title' => 'Unzero filtered headshots',
          'data-pjax' => '0',
          'data-method' => 'POST',
          'data' => [
            'method' => 'post',
            'params' => $searchModel->attributes,
            'confirm' => 'Are you sure you want to unzero the filtered headshots?',
          ],
        ]
      ),
      'visibleButtons' => [
        'unzero' => function ($model) {
          return $model->timer !== null && (int) $model->timer === 0;
        },
      ],
      'buttons' => [
        'zero' => function ($url, $model) {
          return Html::a('<i class="fab fa-creative-commons-zero"></i>', ['/activity/headshot/zero', 'player_id' => $model->player_id, 'target_id' => $model->target_id], [
            'class' => 'zero-headshot',
            'title' => 'Zero out headshot and points',
            'data-pjax' => '0',
            'data-description' => 'This operation zeroes out the current headshot timer and points for the player, it also activates the writeup for this player & target (if any). Are you absolutely sure you absolutely sure about this?',
          ]);
        },
        'unzero' => function ($url, $model) {
          return Html::a('<i class="fas fa-undo"></i>', ['/activity/headshot/unzero', 'player_id' => $model->player_id, 'target_id' => $model->target_id], [
            'title' => 'Unzero headshot and points',
            'data-pjax' => '0',
            'data-method' => 'POST',
            'data-confirm' => 'This operation restores the headshot timer and points for the player and removes the writeup activation added by the zero out. Are you sure?',
          ]);
        },
      ]
    ],
  ],
]);
Pjax::end();
echo $this->render('@app/modules/activity/views/headshot/_zero_modal', ['notifyDefault' => true]);
