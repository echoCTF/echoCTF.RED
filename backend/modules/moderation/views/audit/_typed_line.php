<?php

use yii\helpers\Html;

/* @var $line array a command of the story or a line of the summary */
$faint = function ($text) {
  return '<span class="text-muted" style="opacity:.6">' . Html::encode($text) . '</span>';
};
$html = '';
foreach ((array)($line['keys'] ?? []) as $part) {
  list($kind, $text) = $part;
  switch ($kind) {
    case 'typed':
      $html .= Html::encode($text);
      break;
    case 'key':
      $html .= '<span class="text-primary font-weight-bold">' . Html::encode("[$text]") . '</span>';
      break;
    case 'ran':
      $html .= $faint(" → $text");
      break;
    default:
      $html .= $faint($text);
  }
}
?>
<div style="white-space:pre-wrap">$ <?= $html === '' ? Html::encode((string)($line['text'] ?? '')) : $html ?></div>
