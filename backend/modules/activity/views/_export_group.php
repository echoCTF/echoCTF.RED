<?php

/**
 * Small form that exports a single group (the `academic` column of players).
 * Not shown when the platform has no groups.
 *
 * @var string $action Route of the export action
 * @var string $label  Button label
 */

use yii\helpers\Html;

if (intval(\Yii::$app->sys->academic_grouping) <= 0) {
  return;
}
$items = [];
for ($i = 0; $i < intval(\Yii::$app->sys->academic_grouping); $i++) {
  $items[$i] = $i . ': ' . \Yii::$app->sys->{'academic_' . $i . 'short'};
}
echo Html::beginForm([$action], 'get', ['class' => 'd-inline-flex align-items-center gap-1']);
echo Html::dropDownList('group', null, $items, ['class' => 'form-select form-select-sm w-auto']);
echo Html::submitButton($label, ['class' => 'btn btn-sm btn-warning']);
echo Html::endForm();
