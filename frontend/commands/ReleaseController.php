<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Query;
use app\models\Player;

/**
 * Release announcements
 */
class ReleaseController extends Controller
{
  /**
   * Mail the "new target" news of the last 24 hours that were not mailed yet
   * to the active players that opted in to receive emails, one email per player.
   * Each news entry is marked as mailed before the mails go out, so a failed
   * run does not send it twice.
   *
   * ./frontend/yii release/mail
   */
  public function actionMail()
  {
    if (Yii::$app->sys->disable_release_announcements) {
      echo "Release announcements are disabled.\n";
      return ExitCode::OK;
    }
    $news = (new Query())->from('news')
      ->where(['like', 'category', 'new-target.svg'])
      ->andWhere(['mailed_at' => null])
      ->andWhere('created_at > NOW() - INTERVAL 1 DAY')
      ->orderBy(['id' => SORT_ASC])
      ->all();
    if ($news === []) {
      return ExitCode::OK;
    }
    Yii::$app->db->createCommand()->update('news', ['mailed_at' => new \yii\db\Expression('NOW()')], ['id' => array_column($news, 'id')])->execute();

    $domain = Yii::$app->sys->offense_domain;
    $subject = Yii::t('app', 'New targets on {event_name}', ['event_name' => trim(Yii::$app->sys->event_name)]);
    foreach ($news as $k => $n) {
      $url = sprintf('https://%s/dashboard/news/%d', $domain, $n['id']);
      $news[$k]['txt'] = $n['title'] . ' ' . $url . "\n";
      $news[$k]['html'] = '<p><a href="' . \yii\helpers\Html::encode($url) . '">' . \yii\helpers\Html::encode($n['title']) . '</a></p>';
    }

    $sent = 0;
    $query = Player::find()
      ->innerJoin('profile', 'profile.player_id=player.id')
      ->where(['profile.mail_optin' => 1, 'player.active' => 1, 'player.status' => Player::STATUS_ACTIVE]);
    foreach ($query->each(100) as $player) {
      // entries for all and the ones of the grouping of the player
      $visible = array_filter($news, function ($n) use ($player) {
        return $n['grouping'] === null || (int) $n['grouping'] === (int) $player->academic;
      });
      if ($visible === []) {
        continue;
      }
      if ($player->mail($subject, implode('', array_column($visible, 'html')), implode('', array_column($visible, 'txt')))) {
        $sent++;
      }
    }
    printf("Mailed %d news entries to %d players\n", count($news), $sent);
    return ExitCode::OK;
  }
}
