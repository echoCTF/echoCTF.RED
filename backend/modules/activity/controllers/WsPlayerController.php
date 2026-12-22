<?php

namespace app\modules\activity\controllers;

use Yii;
use app\components\BaseController;
use app\modules\frontend\models\Player;
use app\services\ServerPublisher;
use app\services\WsServerClient;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;

/**
 * WsPlayerController lists the players connected to the ws-server.
 */
class WsPlayerController extends BaseController
{
  /**
   * @inheritDoc
   */
  public function behaviors()
  {
    return ArrayHelper::merge(
      parent::behaviors(),
      [
        'verbs' => [
          'actions' => [
            'reload' => ['POST'],
            'api-notifications' => ['POST'],
          ],
        ],
      ]
    );
  }

  /**
   * Lists the connected players.
   *
   * @return string
   */
  public function actionIndex()
  {
    $ids = (new WsServerClient(Yii::$app->params['serverPublisher']))->players();
    $dataProvider = new ActiveDataProvider([
      'query' => Player::find()->with('profile')->where(['player.id' => $ids ?? []]),
    ]);

    return $this->render('index', [
      'dataProvider' => $dataProvider,
      'available' => $ids !== null,
    ]);
  }

  /**
   * Tells the player's browser to reload the page.
   *
   * @param int $id Player ID
   * @return \yii\web\Response
   */
  public function actionReload($id)
  {
    return $this->send($id, 'reload');
  }

  /**
   * Tells the player's browser to fetch the pending notifications.
   *
   * @param int $id Player ID
   * @return \yii\web\Response
   */
  public function actionApiNotifications($id)
  {
    return $this->send($id, 'apiNotifications');
  }

  /**
   * Publishes an event without payload to the player and redirects back.
   *
   * @param int    $id Player ID
   * @param string $event
   * @return \yii\web\Response
   */
  private function send($id, string $event)
  {
    try {
      (new ServerPublisher(Yii::$app->params['serverPublisher']))->publish((string) $id, $event, []);
      Yii::$app->session->setFlash('success', Yii::t('app', 'Sent {event} to player {id}.', ['event' => $event, 'id' => (int) $id]));
    } catch (\Throwable $e) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'Failed to send {event} to player {id}.', ['event' => $event, 'id' => (int) $id]));
    }
    return $this->redirectBack();
  }
}
