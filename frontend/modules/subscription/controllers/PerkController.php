<?php

namespace app\modules\subscription\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\data\ActiveDataProvider;
use yii\base\UserException;

use app\overloads\yii\filters\AccessControl;

use app\modules\target\models\Target;

use app\modules\network\models\PrivateNetworkTarget;
use app\modules\network\models\PrivateNetwork;

use \app\modules\subscription\models\PlayerSubscription;
use \app\modules\subscription\models\PlayerProduct;
use \app\modules\subscription\models\Customer;
use \app\modules\subscription\models\Product;
use \app\modules\subscription\models\Price;
use \app\models\Grouping;
use \app\models\GroupingInvite;
use \app\models\Player;

/**
 * Perk controller for the `subscription` module
 */
class PerkController extends \app\components\BaseController
{

  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'class' => AccessControl::class,
        'only' => ['configure', 'community'],
        'rules' => [
          [
            'allow' => false,
            'actions' => ['configure', 'community'],
            'matchCallback' => function () {
              return \Yii::$app->sys->subscriptions_emergency_suspend === true || \Yii::$app->sys->subscriptions_menu_show !== true;
            },
            'denyCallback' => function () {
              Yii::$app->session->setFlash('info', \Yii::t('app', 'This area is temporarily disabled, please try again in a couple of hours.'));
              return  \Yii::$app->getResponse()->redirect([\Yii::$app->sys->default_homepage]);
            }
          ],
          [
            'allow' => true,
            'roles' => ['@'],
          ],
        ],
      ],
    ]);
  }

  public function actions()
  {
    $actions = parent::actions();
    return $actions;
  }


  public function actionConfigure($id)
  {
    try {
      $model = $this->findModel($id);
      $view = $model->product->shortcode;
      $viewPath = $this->getViewPath() . DIRECTORY_SEPARATOR . $view . '.php';
      if (Yii::$app->request->isPost && Yii::$app->request->post('target_id') !== null) {
        return $this->{'process' . $view}($model) ?? $this->redirect(['/subscription/perk/configure', 'id' => $model->id]);
      }

      if (file_exists($viewPath)) {
        return $this->render($view, [
          'model' => $model
        ]);
      }
      throw new \yii\web\NotFoundHttpException("Perk is not configurable!");
    } catch (\Throwable $e) {
      \Yii::$app->session->setFlash('error', $e->getMessage());
    }
    return $this->redirect(['/subscription/default/index']);
  }

  /**
   * Configuration page of the community grouping of the player
   */
  public function actionCommunity()
  {
    $grouping = Grouping::findOne(['player_id' => Yii::$app->user->id]);
    if ($grouping === null) {
      throw new \yii\web\NotFoundHttpException(\Yii::t('app', 'The requested page does not exist.'));
    }

    if (Yii::$app->request->isPost) {
      $this->processCommunity($grouping);
      return $this->redirect(['/subscription/perk/community']);
    }

    return $this->render('community', [
      'grouping' => $grouping,
      'members' => Player::find()->where(['academic' => $grouping->id, 'status' => Grouping::SEAT_STATUSES])->orderBy(['username' => SORT_ASC])->all(),
    ]);
  }

  protected function processCommunity($grouping)
  {
    $request = Yii::$app->request;
    $error = null;
    switch ($request->post('do')) {
      case 'name':
        $error = $grouping->submitNames((string) $request->post('name'), (string) $request->post('short'));
        break;
      case 'filter':
        $error = $grouping->requestFilter((string) $request->post('type'), (string) $request->post('value'));
        break;
      case 'invite':
        if (!$grouping->createInvite()) {
          $error = \Yii::t('app', 'You have the maximum number of unused invite links.');
        }
        break;
      case 'revoke':
        GroupingInvite::deleteAll(['id' => (int) $request->post('id'), 'grouping_id' => $grouping->id, 'single_use' => 1, 'uses' => 0]);
        break;
      case 'remove':
        $member = Player::findOne(['id' => (int) $request->post('id'), 'academic' => $grouping->id]);
        if ($member !== null && (int) $member->id !== (int) $grouping->player_id) {
          Yii::$app->db->transaction(function () use ($member) {
            Grouping::movePlayer($member->id, 0);
          });
        }
        break;
    }
    if ($error !== null) {
      Yii::$app->session->setFlash('error', $error);
    }
  }

  protected function findModel($id)
  {
    if (($model = PlayerProduct::find()->where(['id' => $id])->mine()->active()->one()) !== null) {
      return $model;
    }

    throw new \yii\web\NotFoundHttpException(\Yii::t('app', 'The requested product does not exist.'));
  }

  protected function processteamNetwork($model)
  {
    $targetId = intval(Yii::$app->request->post('target_id'));
    if ($targetId === 0)
      return;
    $target = Target::find()->where(['id' => intval($targetId), 'active' => 1, 'instance_allowed' => 1])->one();
    if ($target === null)
      return;
    // Only targets from networks the player can access
    Yii::$app->getModule('target')->checkNetwork($target);

    // One request at a time per product, so parallel requests can't all pass the limit check; waits at most 5 seconds
    $lock = 'perk_private_network_' . intval($model->id);
    $mutex = new \yii\mutex\MysqlMutex(['db' => Yii::$app->db]);
    if (!$mutex->acquire($lock, 5)) {
      \Yii::$app->session->setFlash('warning', \Yii::t('app', 'Another request for this network is in progress, please try again.'));
      return;
    }
    try {
      $model->refresh();
      return $this->addPrivateNetworkTarget($model, $target, $targetId);
    } finally {
      $mutex->release($lock);
    }
  }

  protected function addPrivateNetworkTarget($model, $target, $targetId)
  {
    if (isset($model->metadataObj->private_network_id)) {
      $privateNetwork = PrivateNetwork::findOne($model->metadataObj->private_network_id);
    } else {
      $transaction = Yii::$app->db->beginTransaction();
      try {
        $privateNetwork = new PrivateNetwork([
          'name' => 'player_product_' . $model->id,
          'player_id' => Yii::$app->user->id,
          'team_accessible' => isset($model->product->metadataObj->team_accessible) ? $model->product->metadataObj->team_accessible : 0,
        ]);

        if (!$privateNetwork->save())
          throw new UserException(implode(", ", $privateNetwork->getErrorSummary(false)));

        $privateNetwork->refresh();
        $metadata = json_decode($model->metadata);
        $metadata->private_network_id = $privateNetwork->id;
        $model->metadata = json_encode($metadata);
        if (!$model->save())
          throw new UserException(implode(", ", $model->getErrorSummary(false)));
        $transaction->commit();
      } catch (\Throwable $e) {
        $transaction->rollBack();
        \Yii::$app->session->setFlash('error', $e->getMessage());
      }
    }

    if ($privateNetwork === null)
      return;

    // Check if network if full
    if (isset($model->product->metadataObj->private_instances) && count($privateNetwork->privateTargets) >= intval($model->product->metadataObj->private_instances)) {
      \Yii::$app->session->setFlash('warning', 'You have reached your maximum number of targets for this network!');
      return $this->redirect(['/network/private/view', 'id' => $privateNetwork->id]);
    }

    try {
      $pnt = new PrivateNetworkTarget(['private_network_id' => $privateNetwork->id, 'target_id' => $targetId]);
      if (!$pnt->save())
        throw new UserException(implode(" ", $pnt->getErrorSummary(true)));
      \Yii::$app->session->setFlash('success', \Yii::t('app', 'Target {name} added to your network!', ['name' => $target->name]));
    } catch (\Throwable $e) {
      if (isset($e->errorInfo) && is_array($e->errorInfo) && $e->errorInfo[1] == 1062) {
        \Yii::$app->session->setFlash('warning', \Yii::t('app', 'Target {name} is already in your network!', ['name' => $target->name]));
      } else
        \Yii::$app->session->setFlash('error', $e->getMessage());
    }
  }
}
