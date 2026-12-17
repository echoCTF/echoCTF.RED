<?php

namespace app\modules\sales\controllers;

use Yii;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use app\modules\sales\components\QueryChart;
use app\modules\sales\components\QuerySql;
use app\modules\sales\models\SavedQuery;

/**
 * Runs the saved read-only business queries of the table saved_query, exports
 * the result as CSV and lets admins add, edit and delete them. The SQL comes from
 * the table only, never from the request of a run. A query runs in a read only
 * transaction. Admins only: some queries return player emails.
 */
class SavedQueryController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return array_merge(
      parent::behaviors(),
      [
        'verbs' => [
          'class' => VerbFilter::class,
          'actions' => ['delete' => ['POST']],
        ],
      ]
    );
  }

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
   * Runs one query and shows the first rows and a chart. A query that uses the placeholders :start and :end
   * also shows the date range, the end date is not included.
   * @param string $id the key of the query
   * @param string|null $start Y-m-d
   * @param string|null $end Y-m-d
   * @param string|null $y the value column of a bar chart
   * @return string
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionRun($id, $start = null, $end = null, $y = null)
  {
    $query = $this->findQuery($id);
    list($start, $end) = $this->range($query['sql'], $start, $end);
    $rows = SavedQuery::fetchRows($query['sql'], $start, $end);
    $chartColumns = QueryChart::columns($rows);
    if ($chartColumns !== null && !in_array($y, $chartColumns['values'], true)) {
      $y = QueryChart::defaultColumn($rows, $chartColumns['values']);
    }
    return $this->render('run', [
      'id' => $id,
      'query' => $query,
      'total' => count($rows),
      'rows' => array_slice($rows, 0, self::PREVIEW_ROWS),
      'hasRange' => QuerySql::hasRange($query['sql']),
      'start' => $start,
      'end' => $end,
      'chartColumns' => $chartColumns,
      'charts' => $query['show_chart'] ? QueryChart::charts($rows, $y) : [],
      'y' => $y,
    ]);
  }

  /**
   * Runs one query and downloads all rows as CSV
   * @param string $id the key of the query
   * @param string|null $start Y-m-d
   * @param string|null $end Y-m-d
   * @return \yii\web\Response
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionDownload($id, $start = null, $end = null)
  {
    $query = $this->findQuery($id);
    list($start, $end) = $this->range($query['sql'], $start, $end, false);
    $rows = SavedQuery::fetchRows($query['sql'], $start, $end);
    $csv = fopen('php://temp/maxmemory:' . (5 * 1024 * 1024), 'r+');
    if (count($rows) > 0) {
      \app\components\helpers\Csv::put($csv, array_keys($rows[0]));
      foreach ($rows as $row) {
        \app\components\helpers\Csv::put($csv, $row);
      }
    }
    rewind($csv);
    return Yii::$app->response->sendStreamAsFile($csv, 'query-' . $id . '-' . date('Ymd') . '.csv');
  }

  /**
   * The date range of a run: the dates of the request when both are valid and the start is before the end,
   * otherwise the default range of the query, with a message when a date was given.
   * @param string $sql the SQL of the query
   * @param string|null $start
   * @param string|null $end
   * @param bool $flash false for a download, which has no page to show the message
   * @return string[] start and end as Y-m-d, both null for a query without the placeholders
   */
  protected function range($sql, $start, $end, $flash = true)
  {
    if (!QuerySql::hasRange($sql)) {
      return [null, null];
    }
    list($defaultStart, $defaultEnd) = QuerySql::defaultRange($sql);
    if ($start === null && $end === null) {
      return [$defaultStart, $defaultEnd];
    }
    if (!QuerySql::validDate($start) || !QuerySql::validDate($end) || $start >= $end) {
      if ($flash) {
        Yii::$app->session->setFlash('error', Yii::t('app', 'The dates must be written as YYYY-MM-DD and the start must be before the end. The default range is shown.'));
      }
      return [$defaultStart, $defaultEnd];
    }

    return [$start, $end];
  }

  /**
   * Autocomplete of the groups for the form of a query: the existing groups that
   * contain the term and the term itself as a new group
   * @param string $term what was typed
   * @param bool $load true when the form loads the saved value
   * @return array the items of the autocomplete widget
   */
  public function actionAjaxSearch($term, $load = false)
  {
    Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
    $term = trim($term);
    if (!Yii::$app->request->isAjax || $term === '') {
      return [];
    }
    if ($load) {
      return [['id' => $term, 'label' => $term, 'value' => $term]];
    }
    $results = [];
    $exact = false;
    foreach (SavedQuery::groups() as $group) {
      if (stripos($group, $term) !== false) {
        $results[] = ['id' => $group, 'label' => $group, 'value' => $group];
        $exact = $exact || strcasecmp($group, $term) === 0;
      }
    }
    if (!$exact) {
      $results[] = ['id' => $term, 'label' => Yii::t('app', 'New group: {group}', ['group' => $term]), 'value' => $term];
    }

    return $results;
  }

  /**
   * Adds a query
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new SavedQuery();
    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Query {id} saved.', ['id' => $model->id]));
      return $this->redirect(['list']);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * Edits a query, its key cannot change
   * @param string $id
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);
    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      Yii::$app->session->setFlash('success', Yii::t('app', 'Query {id} saved.', ['id' => $model->id]));
      return $this->redirect(['list']);
    }

    return $this->render('update', ['model' => $model]);
  }

  /**
   * Deletes a query that no promo campaign uses
   * @param string $id
   * @return \yii\web\Response
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionDelete($id)
  {
    $model = $this->findModel($id);
    if ($model->campaignCount > 0) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Query {id} is used by a promo campaign, it cannot be deleted.', ['id' => $model->id]));
    } else {
      $model->delete();
      Yii::$app->session->setFlash('success', Yii::t('app', 'Query {id} deleted.', ['id' => $id]));
    }

    return $this->redirect(['list']);
  }

  /**
   * @return array the saved queries
   */
  protected function queries()
  {
    return SavedQuery::all();
  }

  /**
   * @param string $id
   * @return SavedQuery
   * @throws NotFoundHttpException for an unknown query
   */
  protected function findModel($id)
  {
    $model = SavedQuery::findOne($id);
    if ($model === null) {
      throw new NotFoundHttpException('Unknown query.');
    }

    return $model;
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
