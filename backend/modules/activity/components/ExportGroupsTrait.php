<?php

namespace app\modules\activity\components;

use Yii;

/**
 * For the score controllers that export per group (the `academic` column of
 * players).
 */
trait ExportGroupsTrait
{
  /**
   * Groups to export: only the one given in the `group` query parameter, or
   * every group when it is absent. Group 0 always exists, the others are 1 to
   * academic_grouping - 1.
   * @return int[]
   * @throws \yii\web\NotFoundHttpException when the group does not exist
   */
  protected function exportGroups()
  {
    $last = max(0, (int) Yii::$app->sys->academic_grouping - 1);
    $group = Yii::$app->request->get('group');
    if ($group === null || $group === '') {
      return range(0, $last);
    }
    if (!ctype_digit((string) $group) || (int) $group > $last) {
      throw new \yii\web\NotFoundHttpException('Unknown group.');
    }
    return [(int) $group];
  }
}
