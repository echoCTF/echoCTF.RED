<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $groups array[] each bundle of the pair: its session, casts, others and hidden, see _replay_tab */
?>
<?php foreach ($groups as $g) : ?>
  <h5 class="pt-3 font-monospace"><?= Html::a(Html::encode(substr($g['session']->bundle, 0, 8)), ['view', 'id' => $g['session']->id], ['title' => $g['session']->bundle]) ?>
    <span class="text-muted small"><?= Html::encode($g['session']->started_at ?? '?') ?></span></h5>
  <?= $this->render('_replay_tab', ['model' => $g['session'], 'casts' => $g['casts'], 'others' => $g['others'], 'hidden' => $g['hidden']]) ?>
<?php endforeach; ?>
