<?php

namespace app\modules\moderation\controllers;

use Yii;
use app\modules\moderation\models\SharedNetwork;
use app\modules\moderation\models\SharedNetworkSearch;
use app\modules\activity\models\PlayerLastSearch;
use app\modules\activity\models\PlayerVpnHistorySearch;
use app\modules\activity\models\SessionsSearch;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * SharedNetworkController implements the CRUD actions for SharedNetwork model.
 */
class SharedNetworkController extends \app\components\BaseController
{
  /**
   * @inheritDoc
   */
  public function behaviors()
  {
    return array_merge(
      parent::behaviors(),
      [
        'verbs' => [
          'class' => VerbFilter::class,
          'actions' => [
            'delete' => ['POST'],
          ],
        ],
      ]
    );
  }

  /**
   * Lists all SharedNetwork models.
   *
   * @return string
   */
  public function actionIndex()
  {
    $searchModel = new SharedNetworkSearch();
    $dataProvider = $searchModel->search($this->request->queryParams);

    return $this->render('index', [
      'searchModel' => $searchModel,
      'dataProvider' => $dataProvider,
    ]);
  }

  /**
   * Displays a single SharedNetwork model.
   * @param int $id ID
   * @return string
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionView($id)
  {
    $model = $this->findModel($id);

    $vpnSearch = new PlayerVpnHistorySearch(['sharedNetwork' => $model]);
    $vpnProvider = $vpnSearch->search($this->request->queryParams);
    $this->prepareProvider($vpnProvider, 'vpn', 'player_vpn_history', [
      'id' => 'id',
      'player_id' => 'player_id',
      'vpn_remote_address' => 'vpn_remote_address',
      'vpn_local_address' => 'vpn_local_address',
      'ts' => 'ts',
    ], ['ts' => SORT_DESC]);

    $lastSearch = new PlayerLastSearch(['sharedNetwork' => $model]);
    $lastProvider = $lastSearch->search($this->request->queryParams);
    $this->prepareProvider($lastProvider, 'last', 'player_last', [
      'id' => 'id',
      'signup_ip' => 'signup_ip',
      'signin_ip' => 'signin_ip',
      'vpn_remote_address' => 'vpn_remote_address',
      'vpn_local_address' => 'vpn_local_address',
      'on_pui' => 'on_pui',
      'on_vpn' => 'on_vpn',
    ]);

    $sessionsSearch = new SessionsSearch(['sharedNetwork' => $model]);
    $sessionsProvider = $sessionsSearch->search($this->request->queryParams);
    $this->prepareProvider($sessionsProvider, 'sessions', 'sessions', [
      'id' => 'id',
      'player_id' => 'player_id',
      'ts' => 'ts',
      'expire' => 'expire',
      'ipoctet' => 'ip',
    ], ['ts' => SORT_DESC]);

    return $this->render('view', [
      'model' => $model,
      'vpnSearch' => $vpnSearch,
      'vpnHistoryProvider' => $vpnProvider,
      'lastSearch' => $lastSearch,
      'playerLastProvider' => $lastProvider,
      'sessionsSearch' => $sessionsSearch,
      'sessionsProvider' => $sessionsProvider,
    ]);
  }

  /**
   * Gives a provider its own sort and page parameters so the grids on the
   * same page do not interfere, and qualifies the sort columns with the
   * table name because the player table is joined and shares column names.
   *
   * @param ActiveDataProvider $provider
   * @param string $prefix prefix for the sort and page parameter names
   * @param string $table table name used to qualify the columns
   * @param array $columns sort attribute => column name
   * @param array $defaultOrder
   */
  protected function prepareProvider($provider, $prefix, $table, array $columns, array $defaultOrder = [])
  {
    $sort = $provider->getSort();
    $sort->sortParam = $prefix . '-sort';
    foreach ($columns as $attribute => $column)
    {
      $sort->attributes[$attribute] = [
        'asc' => ["{$table}.{$column}" => SORT_ASC],
        'desc' => ["{$table}.{$column}" => SORT_DESC],
      ];
    }
    if (!empty($defaultOrder))
      $sort->defaultOrder = $defaultOrder;
    $provider->getPagination()->pageParam = $prefix . '-page';
    $provider->getPagination()->pageSize = 20;
  }

  /**
   * Creates a new SharedNetwork model.
   * If creation is successful, the browser will be redirected to the 'view' page.
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new SharedNetwork();

    if ($this->request->isPost)
    {
      if ($model->load($this->request->post()) && $model->save())
      {
        Yii::$app->session->addFlash('success', Yii::t('app', 'Shared network {cidr} created', ['cidr' => $model->cidr]));
        return $this->redirect(['view', 'id' => $model->id]);
      }
    }
    else
    {
      $model->loadDefaultValues();
    }

    return $this->render('create', [
      'model' => $model,
    ]);
  }

  /**
   * Updates an existing SharedNetwork model, the description only,
   * since the CIDR affects the containment checks.
   * @param int $id ID
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);

    if ($this->request->isPost && $model->load($this->request->post()) && $model->save())
    {
      Yii::$app->session->addFlash('success', Yii::t('app', 'Shared network {cidr} updated', ['cidr' => $model->cidr]));
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('update', [
      'model' => $model,
    ]);
  }

  /**
   * Deletes an existing SharedNetwork model.
   * If deletion is successful, the browser will be redirected to the 'index' page.
   * @param int $id ID
   * @return \yii\web\Response
   * @throws NotFoundHttpException if the model cannot be found
   */
  public function actionDelete($id)
  {
    $this->findModel($id)->delete();

    return $this->redirect(['index']);
  }

  /**
   * Finds the SharedNetwork model based on its primary key value.
   * If the model is not found, a 404 HTTP exception will be thrown.
   * @param int $id ID
   * @return SharedNetwork the loaded model
   * @throws NotFoundHttpException if the model cannot be found
   */
  protected function findModel($id)
  {
    if (($model = SharedNetwork::findOne(['id' => $id])) !== null)
    {
      return $model;
    }

    throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
  }
}
