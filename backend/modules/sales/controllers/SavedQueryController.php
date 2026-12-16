<?php

namespace app\modules\sales\controllers;

use Yii;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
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
   * Runs one query and shows the first rows
   * @param string $id the key of the query
   * @return string
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionRun($id)
  {
    $query = $this->findQuery($id);
    $rows = SavedQuery::fetchRows($query['sql']);
    return $this->render('run', [
      'id' => $id,
      'query' => $query,
      'total' => count($rows),
      'rows' => array_slice($rows, 0, self::PREVIEW_ROWS),
    ]);
  }

  /**
   * Runs one query and downloads all rows as CSV
   * @param string $id the key of the query
   * @return \yii\web\Response
   * @throws NotFoundHttpException for an unknown query
   */
  public function actionDownload($id)
  {
    $query = $this->findQuery($id);
    $rows = SavedQuery::fetchRows($query['sql']);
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
