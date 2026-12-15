<?php

namespace app\modules\sales\controllers;

use Yii;
use app\modules\sales\components\PromoGenerator;
use app\modules\sales\models\PromoCampaign;
use app\modules\sales\models\PromoCode;
use app\components\BaseController;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

/**
 * Promo campaigns: one single use Stripe promotion code for each player of a
 * mailing, so a sale tells which player and which message it came from. The
 * codes are generated with `./backend/yii promo/generate <id>` and used
 * codes are recorded by the Stripe webhook.
 *
 * Only index and view are open to non admins by BaseController, the pages with
 * the codes and the emails (codes, export) are admin only.
 */
class PromoCampaignController extends BaseController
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
          'actions' => ['delete' => ['POST'], 'generate' => ['POST']],
        ],
      ]
    );
  }

  /**
   * Lists the campaigns with their codes and redemptions
   * @return string
   */
  public function actionIndex()
  {
    $dataProvider = new ActiveDataProvider([
      'query' => PromoCampaign::findWithCounts(),
      'sort' => [
        'defaultOrder' => ['id' => SORT_DESC],
        'attributes' => ['id', 'name', 'percent_off', 'expires_at', 'created_at', 'codes_count', 'redeemed_count', 'passed_on_count'],
      ],
    ]);

    return $this->render('index', ['dataProvider' => $dataProvider]);
  }

  /**
   * @param int $id
   * @return string
   * @throws NotFoundHttpException
   */
  public function actionView($id)
  {
    return $this->render('view', ['model' => $this->findModel($id)]);
  }

  /**
   * @return string|\yii\web\Response
   */
  public function actionCreate()
  {
    $model = new PromoCampaign();
    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('create', ['model' => $model]);
  }

  /**
   * @param int $id
   * @return string|\yii\web\Response
   * @throws NotFoundHttpException
   */
  public function actionUpdate($id)
  {
    $model = $this->findModel($id);
    if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
      return $this->redirect(['view', 'id' => $model->id]);
    }

    return $this->render('update', ['model' => $model]);
  }

  /**
   * A campaign whose codes were generated stays, its codes are valid in Stripe
   * until they expire and the redemptions are the record of the mailing.
   * @param int $id
   * @return \yii\web\Response
   * @throws NotFoundHttpException
   */
  public function actionDelete($id)
  {
    $model = $this->findModel($id);
    if ($model->isLocked || $model->codes_count > 0) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'The codes of this campaign exist in Stripe, it cannot be deleted.'));
      return $this->redirect(['view', 'id' => $model->id]);
    }
    $model->delete();

    return $this->redirect(['index']);
  }

  /**
   * Generates the codes of the campaign that the players of its query do not
   * have yet, the same as `./backend/yii promo/generate`.
   * @param int $id
   * @return \yii\web\Response
   * @throws NotFoundHttpException
   */
  public function actionGenerate($id)
  {
    $model = $this->findModel($id);
    // one request creates a code at Stripe for each player
    ignore_user_abort(true);
    set_time_limit(0);
    $lines = [];
    $result = (new PromoGenerator())->generate($model, false, function ($line) use (&$lines) {
      $lines[] = $line;
    });
    if (is_string($result)) {
      Yii::$app->session->setFlash('error', $result);
    } else {
      $summary = Yii::t('app', '{created} codes created, {skipped} players already had one, {missing} usernames not found, {failed} failed.', $result);
      if ($lines) {
        $summary .= ' ' . implode(' ', array_slice($lines, 0, 10));
      }
      Yii::$app->session->setFlash($result['failed'] ? 'error' : 'success', $summary);
    }

    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * Lists the codes of a campaign
   * @param int $id
   * @return string
   * @throws NotFoundHttpException
   */
  public function actionCodes($id)
  {
    $model = $this->findModel($id);
    $dataProvider = new ActiveDataProvider([
      'query' => PromoCode::find()->with('player')->where(['campaign_id' => $model->id]),
      'sort' => ['defaultOrder' => ['id' => SORT_ASC]],
    ]);

    return $this->render('codes', ['model' => $model, 'dataProvider' => $dataProvider]);
  }

  /**
   * Downloads the codes of a campaign as CSV for the mail merge: email, username,
   * full name, code, when the code was used and the player that used it. Contains
   * player emails.
   * @param int $id
   * @return \yii\web\Response
   * @throws NotFoundHttpException
   */
  public function actionExport($id)
  {
    $model = $this->findModel($id);
    $rows = (new Query())
      ->select(['p.email', 'p.username', 'p.fullname', 'c.code', 'c.redeemed_at', 'redeemed_by' => 'r.username'])
      ->from(['c' => 'promo_code'])
      ->innerJoin(['p' => 'player'], 'p.id = c.player_id')
      ->leftJoin(['r' => 'player'], 'r.id = c.redeemed_player_id')
      ->where(['c.campaign_id' => $model->id])
      ->orderBy(['c.id' => SORT_ASC])
      ->all();
    $csv = fopen('php://temp/maxmemory:' . (5 * 1024 * 1024), 'r+');
    fputcsv($csv, ['email', 'username', 'fullname', 'code', 'redeemed_at', 'redeemed_by']);
    foreach ($rows as $row) {
      // a spreadsheet runs a cell that starts with one of these as a formula
      foreach (['email', 'username', 'fullname', 'redeemed_by'] as $field) {
        if ($row[$field] !== null && preg_match('/^[=+\-@\t\r]/', $row[$field])) {
          $row[$field] = "'" . $row[$field];
        }
      }
      fputcsv($csv, $row);
    }
    rewind($csv);

    return Yii::$app->response->sendStreamAsFile($csv, 'promo-' . $model->name . '-' . date('Ymd') . '.csv');
  }

  /**
   * @param int $id
   * @return PromoCampaign with the counts of its codes
   * @throws NotFoundHttpException
   */
  protected function findModel($id)
  {
    $model = PromoCampaign::findWithCounts()->where(['promo_campaign.id' => $id])->one();
    if ($model === null) {
      throw new NotFoundHttpException(Yii::t('app', 'The requested page does not exist.'));
    }

    return $model;
  }
}
