<?php

use yii\widgets\Pjax;
use yii\grid\GridView;
?>
<?php Pjax::begin(['id' => 'badgesPJ', 'enablePushState' => false, 'enableReplaceState' => false,]); ?>
<?= GridView::widget([
  'id' => 'badges',
  'dataProvider' => $dataProvider,
  'filterModel' => $searchModel,
  'columns' => [
    'badge_id',
    [
      'attribute' => 'badge',
      'value' => 'badge.name',
    ],
    [
      'label' => 'Points',
      'value' => 'badge.points',
    ],
    'ts',
  ],
]);
Pjax::end();
