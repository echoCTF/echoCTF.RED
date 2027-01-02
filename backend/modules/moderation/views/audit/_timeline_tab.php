<?php

use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;
use app\components\AuditBundle;

/* @var $this yii\web\View */
/* @var $timeline string|null timeline.txt */
/* @var $timelineRows array|null the rows of timeline.jsonl */
/* @var $evidenceRows app\components\AuditEvidenceRows */
/* @var $timelineSearch app\modules\moderation\models\AuditTimelineSearch */
/* @var $timelineProvider yii\data\ArrayDataProvider|null */
/* @var $bundleFilter string[]|null bundle => its short name, the bundles of a pair that have timeline events */
?>
<?php
$merged = $merged ?? false;
$bundleFilter = $bundleFilter ?? [];
?>
<div class="pt-3">
<?php if ($timelineRows === null && $timeline === null) : ?>
  <p class="text-muted">Not converted yet.</p>
<?php endif; ?>
<?php if ($timelineRows !== null) : ?>
  <h5>Timeline (<?= count($timelineRows) ?>)</h5>
    <?php Pjax::begin(['id' => 'audit-timeline', 'timeout' => 10000, 'enablePushState' => false, 'enableReplaceState' => false]); ?>
    <?= GridView::widget([
      'id' => 'audit-timeline-grid',
      'dataProvider' => $timelineProvider,
      'filterModel' => $timelineSearch,
      'tableOptions' => ['class' => 'table table-sm table-striped font-monospace'],
      'rowOptions' => function ($e) use ($evidenceRows) {
        return $evidenceRows::options($evidenceRows->event($e));
      },
      'columns' => [
        ['attribute' => 'n', 'label' => '#'],
        [
          'attribute' => 'bundle',
          'label' => 'Bundle',
          'visible' => $merged,
          'filter' => $bundleFilter,
          'value' => function ($e) {
            return substr((string)($e['bundle'] ?? ''), 0, 8);
          },
        ],
        [
          'attribute' => 't',
          'label' => 'Time',
          'contentOptions' => function ($e) use ($evidenceRows) {
            return AuditBundle::utcTitle($evidenceRows->eventStart($e), $e['t']);
          },
          'value' => function ($e) {
            return '+' . sprintf('%010.6f', $e['t']);
          },
        ],
        ['attribute' => 'kind', 'filter' => \app\modules\moderation\models\AuditTimelineSearch::KINDS],
        'stream',
        [
          'attribute' => 'bytes',
          'label' => 'Bytes',
          'value' => function ($e) {
            return $e['bytes'] === null ? '' : $e['bytes'];
          },
        ],
        [
          'attribute' => 'uid',
          'label' => 'User',
          'value' => function ($e) {
            return ($e['uid'] ?? null) === null ? '' : $e['uid'];
          },
        ],
        ['attribute' => 'peer', 'label' => 'Peer'],
        ['attribute' => 'text', 'label' => 'Event'],
      ],
    ]) ?>
    <?php Pjax::end(); ?>
<?php endif; ?>
<?php if ($timeline !== null) : ?>
  <details class="mb-3">
    <summary><?= $timelineRows !== null ? 'Timeline (text)' : 'Timeline' ?></summary>
    <pre><?= Html::encode($timeline) ?></pre>
  </details>
<?php endif; ?>
</div>
