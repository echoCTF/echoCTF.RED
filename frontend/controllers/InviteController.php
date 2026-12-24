<?php

namespace app\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use app\overloads\yii\filters\AccessControl;
use app\models\Grouping;
use app\models\GroupingInvite;

/**
 * Invite links of the groupings
 */
class InviteController extends \app\components\BaseController
{
  public function behaviors()
  {
    $parent = parent::behaviors();
    unset($parent['access']['rules']['teamsAccess']);
    unset($parent['access']['rules']['eventStartEnd']);
    unset($parent['access']['rules']['eventStart']);

    return ArrayHelper::merge($parent, [
      'access' => [
        'class' => AccessControl::class,
        'rules' => [
          ['allow' => true, 'actions' => ['join'], 'roles' => ['?', '@']],
        ],
      ],
    ]);
  }

  /**
   * Shows the invite and, for a logged in player, joins the grouping on POST.
   * Guests keep the token in the session, so that signing up joins them.
   * @param string $token
   */
  public function actionJoin($token)
  {
    $invite = GroupingInvite::findUsable($token);
    if ($invite === null || $invite->grouping === null) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'This invite link is not valid or has been used.'));
      return $this->redirect(['/site/index']);
    }
    $player = Yii::$app->user->identity;
    if ($player !== null && (int) $player->academic === (int) $invite->grouping_id) {
      Yii::$app->session->setFlash('info', Yii::t('app', 'You are already a member of this group.'));
      return $this->redirect(['/dashboard/index']);
    }
    if (!$invite->hasSeat) {
      Yii::$app->session->setFlash('error', $invite->closedMessage);
      return $this->redirect(['/site/index']);
    }

    if (Yii::$app->user->isGuest) {
      Yii::$app->session->set('invite_token', $invite->token);
      Yii::$app->user->setReturnUrl(['/invite/join', 'token' => $invite->token]);
      return $this->render('join', ['invite' => $invite]);
    }

    if (Grouping::find()->where(['player_id' => $player->id])->exists()) {
      Yii::$app->session->setFlash('error', Yii::t('app', 'You own a group, you cannot join another one.'));
      return $this->redirect(['/dashboard/index']);
    }

    if (Yii::$app->request->isPost) {
      $joined = Yii::$app->db->transaction(function () use ($invite, $player) {
        if (!$invite->consume($player->id)) {
          return false;
        }
        Grouping::movePlayer($player->id, $invite->grouping_id);
        return true;
      });
      if ($joined) {
        // tell the sales contact when the group reached its limit
        \app\components\GroupingLimitNotifier::queue($invite->grouping_id);
      }
      Yii::$app->session->setFlash($joined ? 'success' : 'error', $joined ? Yii::t('app', 'You joined the group.') : Yii::t('app', 'This invite link is not valid or has been used.'));
      Yii::$app->session->remove('invite_token');
      return $this->redirect(['/dashboard/index']);
    }

    return $this->render('join', ['invite' => $invite]);
  }
}
