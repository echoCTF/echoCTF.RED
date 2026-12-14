<?php

namespace app\modules\sales\controllers;

use Yii;
use yii\web\Controller;
use app\modules\sales\models\PlayerCustomerSearch;
use yii\helpers\ArrayHelper;
use yii\data\ArrayDataProvider;

/**
 * Default controller for the `sales` module
 */
class DefaultController extends \app\components\BaseController
{
  /**
   * {@inheritdoc}
   */
   public function behaviors()
   {
     return ArrayHelper::merge(parent::behaviors(),[]);
   }

    /**
     * Renders the index / semi-dashboard view for the sales module
     * @return string
     */
    public function actionIndex()
    {
      return $this->render('index');
    }

    /**
     * Players that paid with the same card, and players with payments that
     * share a signup or signin IP (shared networks are left out)
     * @return string
     */
    public function actionSharedPayments()
    {
      $db = Yii::$app->db;
      $cards = new ArrayDataProvider([
        'allModels' => $db->createCommand(
          "SELECT h.card_fingerprint, COUNT(DISTINCT h.player_id) AS players,
                  GROUP_CONCAT(DISTINCT p.username ORDER BY p.username SEPARATOR ', ') AS usernames
           FROM player_payment_history h JOIN player p ON p.id=h.player_id
           WHERE h.card_fingerprint IS NOT NULL AND h.amount>0
           GROUP BY h.card_fingerprint HAVING players>1
           ORDER BY players DESC"
        )->queryAll(),
        'pagination' => ['pageSize' => 50, 'pageParam' => 'cards-page'],
      ]);
      $ips = new ArrayDataProvider([
        'allModels' => $db->createCommand(
          "SELECT kind, INET_NTOA(ip) AS ip, COUNT(DISTINCT player_id) AS players,
                  GROUP_CONCAT(DISTINCT username ORDER BY username SEPARATOR ', ') AS usernames
           FROM (
             SELECT 'signup' AS kind, l.signup_ip AS ip, p.id AS player_id, p.username
             FROM player_last l JOIN player p ON p.id=l.id
             WHERE l.signup_ip IS NOT NULL
               AND EXISTS (SELECT 1 FROM player_payment_history h WHERE h.player_id=p.id AND h.amount>0)
               AND NOT EXISTS (SELECT 1 FROM shared_network s WHERE (l.signup_ip & s.mask)=s.network)
             UNION ALL
             SELECT 'signin', l.signin_ip, p.id, p.username
             FROM player_last l JOIN player p ON p.id=l.id
             WHERE l.signin_ip IS NOT NULL
               AND EXISTS (SELECT 1 FROM player_payment_history h WHERE h.player_id=p.id AND h.amount>0)
               AND NOT EXISTS (SELECT 1 FROM shared_network s WHERE (l.signin_ip & s.mask)=s.network)
           ) x GROUP BY kind, ip HAVING players>1
           ORDER BY players DESC"
        )->queryAll(),
        'pagination' => ['pageSize' => 50, 'pageParam' => 'ips-page'],
      ]);
      return $this->render('shared-payments', ['cards' => $cards, 'ips' => $ips]);
    }

    /**
     * Monthly VPN connected players, registrations and paying players of the
     * last 12 months, each next to the same month of the previous year
     * @return string
     */
    public function actionBusinessResults()
    {
      $db = Yii::$app->db;
      $from = date('Y-m-01', strtotime('first day of -23 months'));
      $queries = [
        'vpn' => "SELECT DATE_FORMAT(ts,'%Y-%m') AS m, COUNT(DISTINCT player_id) AS n FROM player_vpn_history WHERE ts>=:from GROUP BY m",
        'registrations' => "SELECT DATE_FORMAT(created,'%Y-%m') AS m, COUNT(*) AS n FROM player WHERE created>=:from GROUP BY m",
        'paying' => "SELECT DATE_FORMAT(created_at,'%Y-%m') AS m, COUNT(DISTINCT player_id) AS n FROM player_payment_history WHERE amount>0 AND created_at>=:from GROUP BY m",
      ];
      $data = [];
      foreach ($queries as $key => $sql) {
        $data[$key] = [];
        foreach ($db->createCommand($sql, [':from' => $from])->queryAll() as $row) {
          $data[$key][$row['m']] = intval($row['n']);
        }
      }
      $months = [];
      for ($i = 0; $i < 12; $i++) {
        $months[] = date('Y-m', strtotime("first day of -$i months"));
      }
      return $this->render('business-results', ['months' => $months, 'data' => $data]);
    }
}
