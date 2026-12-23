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
   * every group of the `grouping` table when it is absent. Group 0 always
   * exists.
   * @return int[]
   * @throws \yii\web\NotFoundHttpException when the group does not exist
   */
  protected function exportGroups()
  {
    $ids = \app\modules\frontend\models\Grouping::ids() ?: [0];
    $group = Yii::$app->request->get('group');
    if ($group === null || $group === '') {
      return $ids;
    }
    if (!ctype_digit((string) $group) || !in_array((int) $group, $ids, true)) {
      throw new \yii\web\NotFoundHttpException('Unknown group.');
    }
    return [(int) $group];
  }
}
