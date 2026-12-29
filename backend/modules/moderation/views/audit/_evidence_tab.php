<?php

use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditPair;
use app\modules\frontend\models\Player;
use yii\helpers\Html;
use yii\helpers\Markdown;

/* @var $this yii\web\View */
/* @var $model app\modules\moderation\models\AuditSession|app\modules\moderation\models\AuditPair */
// What a line means is in help/evidence/<kind>.md: the first line is the title, the first
// paragraph is the tooltip and all of it is the modal.
$help = [];
$helpOf = function ($kind) use (&$help) {
  if (!isset($help[$kind])) {
    $file = preg_match('/^[a-z_]+$/', (string)$kind) ? __DIR__ . '/help/evidence/' . $kind . '.md' : '';
    $help[$kind] = null;
    if (is_file($file)) {
      $lines = explode("\n", trim($this->renderFile($file)), 2);
      $body = trim($lines[1] ?? '');
      $help[$kind] = [
        'title' => ltrim($lines[0], "# "),
        'tip' => str_replace('`', '', strtok($body, "\n")),
        'body' => $body,
      ];
    }
  }
  return $help[$kind];
};
// the lines with their kind, what a percentage counts and their details, the paste line split in two
$evidence = AuditSession::pasteSplit($model->evidenceList, $model->featureData, $model->storyData);
$lines = $evidence['lines'];
$kinds = $evidence['kinds'];
$of = $evidence['of'];
$details = $evidence['details'];
$modals = [];
$order = array_keys($lines);
// strongest: by the points at the end of each line, the first line with samples is open. The two paste
// lines stay next to each other, where the one with more points goes, that one first.
$open = null;
if (!empty($strongest)) {
  $points = array_map(function ($line) {
    return preg_match('/([+-]\d+)\s*$/', (string)$line, $m) ? (int)$m[1] : 0;
  }, $lines);
  $group = $groupPoints = [];
  foreach ($order as $i) {
    $first = ($kinds[$i] ?? '') === 'paste' ? array_search('paste', $kinds, true) : $i;
    $group[$i] = $first;
    $groupPoints[$first] = max($groupPoints[$first] ?? $points[$i], $points[$i]);
  }
  usort($order, function ($a, $b) use ($points, $group, $groupPoints) {
    return [$groupPoints[$group[$b]], $group[$a], $points[$b], $a] <=> [$groupPoints[$group[$a]], $group[$b], $points[$a], $b];
  });
  foreach ($order as $i) {
    if (!empty($details[$i]['items'])) {
      $open = $i;
      break;
    }
  }
}
// the paste lines are shown in one group, closed, under one line with their lines and points added up
$paste = array_values(array_filter($order, function ($i) use ($kinds) {
  return ($kinds[$i] ?? '') === 'paste';
}));
$pasteHead = '';
if ($paste) {
  $n = $all = $sum = 0;
  foreach ($paste as $i) {
    if (preg_match('/\((\d+) of (\d+) lines\)/', $lines[$i], $m)) {
      $n += (int)$m[1];
      $all = (int)$m[2];
    }
    $sum += preg_match('/([+-]\d+)\s*$/', $lines[$i], $m) ? (int)$m[1] : 0;
  }
  $pasteHead = 'pasting' . ($all ? ' (' . $n . ' of ' . $all . ' lines)' : '') . ' ' . sprintf('%+d', $sum);
}
?>
<div class="pt-3">
<?php if ($model instanceof AuditPair && ($matches = $model->writeupMatchList)) : ?>
  <?php $authors = Player::find()->select(['username', 'id'])->where(['id' => array_column($matches, 'writeup')])->indexBy('id')->column(); ?>
  <div class="alert alert-warning">
    <strong>Commands found in a writeup: <?= count(array_unique(array_column($matches, 'command'))) ?></strong>
    <table class="table table-sm table-bordered w-auto mt-2 mb-0">
      <tr><th>Time</th><th>Command</th><th>Writeup</th></tr>
      <?php foreach ($matches as $m) : ?>
        <tr>
          <td class="text-nowrap">+<?= Html::encode(number_format((float)($m['t'] ?? 0), 1)) ?>s <span class="text-muted"><?= Html::encode(substr((string)($m['src'] ?? ''), 0, 8)) ?></span></td>
          <td><code style="white-space:pre-wrap;word-break:break-all"><?= Html::encode($m['command']) ?></code></td>
          <td class="text-nowrap"><?= Html::a(Html::encode($authors[$m['writeup']] ?? $m['writeup']), ['/activity/writeup/view', 'player_id' => $m['writeup'], 'target_id' => $model->target_id], ['title' => $m['line'] ?? '']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endif; ?>
<?php if ($lines) : ?>
  <ul>
    <?php foreach ($order as $i) : $line = $lines[$i]; ?>
      <?php if ($paste && $i === $paste[0]) : ?>
        <li><details class="mb-2"><summary><?= Html::encode($pasteHead) ?></summary><ul>
      <?php endif; ?>
      <li>
        <?php $h = $helpOf($kinds[$i] ?? ''); ?>
        <?php if ($h !== null) : $modals[$kinds[$i]] = $h; ?>
          <a href="#" class="text-muted me-1" data-bs-toggle="modal" data-bs-target="#evidence-help-<?= Html::encode($kinds[$i]) ?>" title="<?= Html::encode($h['tip']) ?>" aria-label="<?= Html::encode($h['title']) ?>"><i class="bi bi-question-circle"></i></a>
        <?php endif; ?>
        <?php
        $text = Html::encode($line);
        $o = $of[$i] ?? null;
        if (is_array($o)) {
          $text = preg_replace_callback('/\d+(?:\.\d+)?%/', function ($m) use ($o) {
            return Html::tag('abbr', $m[0], ['title' => (int)$o['part'] . ' of ' . (int)$o['total'] . ' ' . $o['unit']]);
          }, $text, 1);
        }
        ?>
        <?= $text ?>
        <?php $d = $details[$i] ?? null; ?>
        <?php if (is_array($d) && !empty($d['items'])) : ?>
          <details class="mb-2"<?= $i === $open ? ' open' : '' ?>>
            <?php $rows = AuditSession::groupItems($d['items']);
            $count = array_sum(array_column($rows, 'n')); ?>
            <summary class="text-muted">Show the <?= $count ?><?= (int)($d['total'] ?? 0) > $count ? ' of ' . (int)$d['total'] : '' ?> behind it</summary>
            <table class="table table-sm table-bordered w-auto">
              <?php foreach ($rows as $it) : ?>
                <tr>
                  <td class="text-nowrap"><?= Html::encode(gmdate('H:i:s', intdiv((int)$it['t'], 1000000000))) ?></td>
                  <td class="text-nowrap text-muted"><?= Html::encode(trim(implode(' ', $it['src']) . ' ' . $it['note'])) ?></td>
                  <td class="text-nowrap"><?= Html::encode(implode(',', $it['uids']) ?: '-') ?><?= in_array($it['uid_of'], ['input', 'output'], true) ? ' <span class="text-muted small">' . Html::encode($it['uid_of']) . '</span>' : '' ?></td>
                  <td><code style="white-space:pre-wrap;word-break:break-all"><?= Html::encode($it['text']) ?></code><?= $it['n'] > 1 ? ' <span class="text-muted text-nowrap">(repeated ' . $it['n'] . ' times)</span>' : '' ?></td>
                </tr>
              <?php endforeach; ?>
            </table>
          </details>
        <?php endif; ?>
      </li>
      <?php if ($paste && $i === $paste[count($paste) - 1]) : ?>
        </ul></details></li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ul>
<?php else : ?>
  <p class="text-muted">No evidence lines.</p>
<?php endif; ?>
<?php foreach ($modals as $kind => $h) : ?>
  <div class="modal fade" id="evidence-help-<?= Html::encode($kind) ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><?= Html::encode($h['title']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?= Markdown::process($h['body'], 'gfm') ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
