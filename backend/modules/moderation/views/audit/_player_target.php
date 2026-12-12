<?php

use yii\helpers\Html;
use app\widgets\ProfileLink;

/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
/* @var $headshot app\modules\activity\models\Headshot|null the headshot of the player on the target */
/* @var $writeups int writeups of the target */
/* @var $activated app\modules\activity\models\PlayerTargetHelp|null the player activated the writeups of the target */
?>
Player: <?= $model->player_id === null ? '-' : ProfileLink::widget(['player_id' => $model->player_id, 'username' => $model->player->username ?? '', 'actions' => false]) ?>
&middot; Target: <?= $model->target === null ? '-' : Html::a(Html::encode($model->target->name), ['/infrastructure/target/full-view', 'id' => $model->target_id]) ?>
<?php if ($model->player_id !== null && $model->target_id !== null) : ?>
  &middot; Headshot: <?= $headshot === null ? 'no' : Html::a(Html::encode($headshot->created_at ?? 'yes'), ['/activity/headshot/view', 'player_id' => $headshot->player_id, 'target_id' => $headshot->target_id]) ?>
  &middot; Writeups: <?= $writeups === 0 ? 'none' : Html::a(Html::encode($writeups), ['/activity/writeup/index', 'WriteupSearch' => ['target_id' => $model->target_id]]) ?>
  &middot; Writeups activated: <?= $activated === null ? 'no' : Html::a(Html::encode($activated->created_at ?? 'yes'), ['/activity/player-target-help/view', 'player_id' => $activated->player_id, 'target_id' => $activated->target_id]) ?>
<?php endif; ?>
