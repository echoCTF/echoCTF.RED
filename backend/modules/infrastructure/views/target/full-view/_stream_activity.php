<?php

use yii\widgets\Pjax;
use yii\grid\GridView;

Pjax::begin(['id' => 'stream-activityPJ', 'enablePushState' => false, 'enableReplaceState' => false,]);
?>
<h5>Latest Stream Activity</h5>
<?php echo GridView::widget([
  'id' => 'stream-activity',
  'dataProvider' => $dataProvider,
  'filterModel' => $searchModel,
  'layout' => "{summary}\n{items}\n{pager}",
  'columns' => [
    'id',
    [
      'attribute' => 'formatted',
      'format' => 'html',
      'headerOptions' => ['style' => 'width:50%'],
    ],
    [
      'attribute' => 'model',
      'filter' => [
        'treasure' => 'treasure',
        'finding' => 'finding',
        'headshot' => 'headshot',
        'player_target_help' => 'player_target_help',
      ],
    ],
    'model_id',
    'points',
    ['attribute' => 'ts_ago', 'label' => 'When'],
  ],
]);
Pjax::end();
