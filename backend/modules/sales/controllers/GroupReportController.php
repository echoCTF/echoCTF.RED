<?php

namespace app\modules\sales\controllers;

use Yii;
use yii\web\NotFoundHttpException;

/**
 * Progress report of the players of one group (the `academic` column of
 * players), for the owner of an institution, a class, a team or any other group.
 *
 * The actions are not named `index` or `view` on purpose, the base
 * controller lets every logged in user open those, the report is for admins.
 */
class GroupReportController extends \app\components\BaseController
{
  /** Names of the `target.difficulty` values */
  const DIFFICULTIES = ['beginner', 'basic', 'intermediate', 'advanced', 'expert', 'guru', 'insane'];

  /**
   * The form and a preview of the report
   * @param string|null $group the group to report, the form only when empty
   * @param string|null $from first day, Y-m-d, empty for the beginning
   * @param string|null $to last day, Y-m-d, empty for today
   * @param string|null $sort column to order by, see sortColumns()
   * @param string|null $dir asc or desc
   * @return string
   */
  public function actionReport($group = null, $from = null, $to = null, $sort = null, $dir = null)
  {
    $report = ($group === null || $group === '') ? null : $this->buildReport($group, $from, $to, $sort, $dir);
    return $this->render('report', [
      'groups' => $this->groupNames(),
      'group' => $group,
      'from' => $from,
      'to' => $to,
      'sort' => $report['sort'] ?? null,
      'dir' => $report['dir'] ?? null,
      'report' => $report,
      'difficulties' => self::DIFFICULTIES,
    ]);
  }

  /**
   * Download the report as CSV
   * @param string $group the group to report
   * @param string|null $from first day, Y-m-d, empty for the beginning
   * @param string|null $to last day, Y-m-d, empty for today
   * @param string|null $sort column to order by, see sortColumns()
   * @param string|null $dir asc or desc
   * @return \yii\web\Response
   */
  public function actionDownload($group, $from = null, $to = null, $sort = null, $dir = null)
  {
    $r = $this->buildReport($group, $from, $to, $sort, $dir);
    $csv = fopen('php://temp/maxmemory:' . (5 * 1024 * 1024), 'r+');
    \app\components\helpers\Csv::put($csv, ['Group', $r['group'] . ': ' . $r['name']]);
    \app\components\helpers\Csv::put($csv, ['Period', $r['from'] . ' to ' . $r['to']]);
    \app\components\helpers\Csv::put($csv, ['Active players', count($r['rows'])]);
    if ($r['limit'] !== null) {
      \app\components\helpers\Csv::put($csv, ['Product', $r['limit']['product_name'] ?: $r['limit']['product_id']]);
      \app\components\helpers\Csv::put($csv, ['Player limit', $r['limit']['max_players']]);
      \app\components\helpers\Csv::put($csv, ['Player limit used', $r['limit']['players_used'] . ' of ' . $r['limit']['max_players']]);
      \app\components\helpers\Csv::put($csv, ['License ends', $r['limit']['ends_at'] ?: 'no end date']);
    }
    \app\components\helpers\Csv::put($csv, ['No VPN connection in the period', count($r['never'])]);
    \app\components\helpers\Csv::put($csv, ['Generated', date('Y-m-d H:i')]);
    \app\components\helpers\Csv::put($csv, []);
    \app\components\helpers\Csv::put($csv, array_merge(
      ['Username', 'Profile', 'Name', 'Points', 'Machines solved', 'First solve', 'Latest solve'],
      array_map('ucfirst', self::DIFFICULTIES),
      ['Days connected to the VPN', 'Last VPN connection', 'Last activity']
    ));
    foreach ($r['rows'] as $row) {
      $line = [$row['username'], $this->frontendProfileUrl($row['profile_id']), $row['fullname'], $row['points'], $row['solved'], $row['first_solve'], $row['last_solve']];
      foreach (array_keys(self::DIFFICULTIES) as $d) {
        $line[] = $row['d' . $d];
      }
      array_push($line, $row['vpn_days'], $row['last_vpn'] ?: 'none', $row['last_activity'] ?: 'none');
      \app\components\helpers\Csv::put($csv, $line);
    }
    if (count($r['never']) > 0) {
      \app\components\helpers\Csv::put($csv, []);
      \app\components\helpers\Csv::put($csv, ['No VPN connection in the period']);
      foreach ($r['never'] as $username) {
        \app\components\helpers\Csv::put($csv, [$username]);
      }
    }
    rewind($csv);
    return Yii::$app->response->sendStreamAsFile($csv, 'group-report-' . $r['group'] . '.csv');
  }

  /**
   * @param int|null $profileId id of the player's profile
   * @return string link to the profile on the frontend, empty when it cannot be built
   */
  protected function frontendProfileUrl($profileId)
  {
    $domain = Yii::$app->sys->offense_domain;
    if ($profileId === null || $domain === false || $domain === '') {
      return '';
    }
    return 'https://' . $domain . '/profile/' . $profileId;
  }

  /**
   * @return array the groups that exist, group number => name
   */
  protected function groupNames()
  {
    // group 0 always exists, the others are 1 to academic_grouping - 1
    $names = [];
    for ($i = 0; $i < max(1, intval(Yii::$app->sys->academic_grouping)); $i++) {
      $names[$i] = (string) Yii::$app->sys->{'academic_' . $i . 'short'};
    }
    return $names;
  }

  /**
   * Columns that the report can be ordered by
   * @return array column key => label
   */
  public static function sortColumns()
  {
    $columns = [
      'username' => 'Username',
      'points' => 'Points',
      'solved' => 'Solved',
      'first_solve' => 'First solve',
      'last_solve' => 'Latest solve',
    ];
    foreach (self::DIFFICULTIES as $d => $name) {
      $columns['d' . $d] = ucfirst($name);
    }
    return $columns + ['vpn_days' => 'VPN days', 'last_vpn' => 'Last VPN', 'last_activity' => 'Last activity'];
  }

  /**
   * Every value of the report counts only what happened inside the period.
   * Points are the sum of the `stream` points of the period, the same rows
   * that the trigger tai_stream adds up into player_score.
   *
   * @param string $group
   * @param string|null $from
   * @param string|null $to
   * @param string|null $sort a key of sortColumns(), points when empty
   * @param string|null $dir asc or desc, desc when empty
   * @return array group, name, from, to, sort, dir, rows (one per active player),
   *               never (usernames without a VPN connection in the period)
   *               and limit (the grouping_limit row with product_name and players_used, or null)
   * @throws NotFoundHttpException for an unknown group, column or an invalid date
   */
  protected function buildReport($group, $from, $to, $sort = null, $dir = null)
  {
    $names = $this->groupNames();
    if (!ctype_digit((string) $group) || !isset($names[(int) $group])) {
      throw new NotFoundHttpException('Unknown group.');
    }
    $group = (int) $group;
    $sort = ($sort === null || $sort === '') ? 'points' : $sort;
    if (!isset(self::sortColumns()[$sort])) {
      throw new NotFoundHttpException('Unknown column.');
    }
    $dir = ($dir === 'asc') ? 'asc' : 'desc';
    // an empty date means no limit on that side: from the beginning, until today
    $from = $this->parseDate($from) ?: '1970-01-01';
    $to = $this->parseDate($to) ?: date('Y-m-d');
    $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));

    $difficulties = '';
    foreach (array_keys(self::DIFFICULTIES) as $d) {
      $difficulties .= ", COALESCE(SUM(t.difficulty=$d),0) AS d$d";
    }
    $params = [':grp' => $group];
    foreach (['p', 'a', 'v', 'l', 'h'] as $k) {
      $params[':' . $k . 'from'] = $from;
      $params[':' . $k . 'to'] = $toExclusive;
    }
    $rows = Yii::$app->db->createCommand(
      "SELECT p.id, p.username, p.fullname, pr.id AS profile_id,
              (SELECT COALESCE(SUM(s.points),0) FROM stream s
                WHERE s.player_id=p.id AND s.ts>=:pfrom AND s.ts<:pto) AS points,
              COUNT(h.target_id) AS solved, MIN(h.created_at) AS first_solve, MAX(h.created_at) AS last_solve
              $difficulties,
              (SELECT COUNT(DISTINCT DATE(v.ts)) FROM player_vpn_history v
                WHERE v.player_id=p.id AND v.ts>=:vfrom AND v.ts<:vto) AS vpn_days,
              (SELECT MAX(v.ts) FROM player_vpn_history v
                WHERE v.player_id=p.id AND v.ts>=:lfrom AND v.ts<:lto) AS last_vpn,
              (SELECT MAX(s.ts) FROM stream s
                WHERE s.player_id=p.id AND s.ts>=:afrom AND s.ts<:ato) AS last_activity
       FROM player p
       LEFT JOIN profile pr ON pr.player_id=p.id
       LEFT JOIN headshot h ON h.player_id=p.id AND h.created_at>=:hfrom AND h.created_at<:hto
       LEFT JOIN target t ON t.id=h.target_id
       WHERE p.academic=:grp AND p.status=10
       GROUP BY p.id, p.username, p.fullname, pr.id",
      $params
    )->queryAll();

    // rows without a value for the column go last, whatever the direction
    usort($rows, function ($a, $b) use ($sort, $dir) {
      $x = $a[$sort];
      $y = $b[$sort];
      if ($x === null || $y === null) {
        return ($x === null) - ($y === null);
      }
      $c = ($sort === 'username') ? strcasecmp($x, $y) : ($x <=> $y);
      if ($c === 0) {
        $c = strcasecmp($a['username'], $b['username']);
        return $c;
      }
      return $dir === 'asc' ? $c : -$c;
    });

    $never = [];
    foreach ($rows as $row) {
      if ((int) $row['vpn_days'] === 0) {
        $never[] = $row['username'];
      }
    }

    // the license of the group, when a limit is configured for it
    $limit = (new \yii\db\Query())
      ->select(['l.product_id', 'l.max_players', 'l.ends_at', 'product_name' => 'p.name'])
      ->from(['l' => 'grouping_limit'])
      ->leftJoin(['p' => 'product'], 'p.id=l.product_id')
      ->where(['l.grouping' => $group])
      ->one();
    if ($limit !== false) {
      // the players that count towards the limit, the same as GroupingLimit::getPlayerCount()
      $limit['players_used'] = (int) (new \yii\db\Query())->from('player')
        ->where(['academic' => $group, 'status' => [8, 9, 10]])->count();
    }

    return [
      'group' => $group, 'name' => $names[$group], 'from' => $from === '1970-01-01' ? 'beginning' : $from, 'to' => $to,
      'sort' => $sort, 'dir' => $dir,
      'rows' => $rows, 'never' => $never, 'limit' => $limit === false ? null : $limit,
    ];
  }

  /**
   * @param string|null $date
   * @return string|null the date as Y-m-d, null when empty
   * @throws NotFoundHttpException when it is not a valid date
   */
  protected function parseDate($date)
  {
    if ($date === null || $date === '') {
      return null;
    }
    $d = \DateTime::createFromFormat('!Y-m-d', (string) $date);
    if ($d === false || $d->format('Y-m-d') !== $date) {
      throw new NotFoundHttpException('Invalid date.');
    }
    return $date;
  }
}
