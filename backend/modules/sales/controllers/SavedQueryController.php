<?php

namespace app\modules\sales\controllers;

use Yii;
use yii\web\NotFoundHttpException;

/**
 * Runs the saved read-only business queries of queries.php and exports the
 * result as CSV. The SQL comes from that file only, never from the request.
 * Admins only: some queries return player emails.
 */
class SavedQueryController extends \app\components\BaseController
{
  /** @var int rows shown on the page, the CSV has all of them */
  const PREVIEW_ROWS = 100;

  /**
   * Lists the saved queries
   * @return string
   */
  public function actionList()
  {
    return $this->render('list', ['queries' => $this->queries()]);
  }

  /**
   * Runs one query and shows the first rows
   * @param string $id the key in queries.php
   * @return string
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionRun($id)
  {
    $query = $this->findQuery($id);
    $rows = Yii::$app->db->createCommand($query['sql'])->queryAll();
    return $this->render('run', [
      'id' => $id,
      'query' => $query,
      'total' => count($rows),
      'rows' => array_slice($rows, 0, self::PREVIEW_ROWS),
    ]);
  }

  /**
   * Runs one query and downloads all rows as CSV
   * @param string $id the key in queries.php
   * @return \yii\web\Response
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionDownload($id)
  {
    $query = $this->findQuery($id);
    $rows = Yii::$app->db->createCommand($query['sql'])->queryAll();
    $csv = fopen('php://temp/maxmemory:' . (5 * 1024 * 1024), 'r+');
    if (count($rows) > 0) {
      fputcsv($csv, array_keys($rows[0]));
      foreach ($rows as $row) {
        fputcsv($csv, $row);
      }
    }
    rewind($csv);
    return Yii::$app->response->sendStreamAsFile($csv, 'query-' . $id . '-' . date('Ymd') . '.csv');
  }

  /**
   * @return array the saved queries
   */
  protected function queries()
  {
    return require Yii::getAlias('@app/modules/sales/queries.php');
  }

  /**
   * @param string $id
   * @return array title, description and sql
   * @throws NotFoundHttpException for an unknown query
   */
  protected function findQuery($id)
  {
    $queries = $this->queries();
    if (!isset($queries[$id])) {
      throw new NotFoundHttpException('Unknown query.');
    }
    return $queries[$id];
  }
}
