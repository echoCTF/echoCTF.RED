<?php

use yii\db\Migration;

/**
 * Replaces the "Activity" menu and all of its items with a grouped version.
 *
 * The Activity parent is deleted (the foreign key on `parent_id` removes its
 * whole tree) and created again, with the same `sort_order` and `enabled`
 * values, together with the submenus below. The submenus are entries without
 * a url that hold their items.
 *
 * Notifications, Stream
 * Scores: Team Scores, Player Scores, Player Monthly Scores
 * Progress: Player vs Target Progress, Target Player State, Headshots, Player Treasures, Player Findings,
 *           Player vs Challenge Progress, Challenge Solvers, Player Question Answers
 * Writeups: Writeups, Writeup Ratings, Player Activated Writeups
 * VPN: Player VPN History, Player Bandwidth, Player Target Traffic, Spin History, Player Disconnect History
 * Queues: Spin Queue, Player Disconnect Queue
 * WS Server: WS Tokens, WS Token History
 * Player Related: Player Hints, Player Badges, Player Counters NF
 * Support: Reports, Inquiries, Sessions
 */
class m261220_100000_regroup_activity_menu extends Migration
{
  const PARENT_URL = '/activity/default/index';
  const PARENT_LABEL = '<i class="bi bi-bar-chart-fill"></i> Activity';

  /**
   * @var array the new items, each one is [label, url, visibility, children]
   */
  public $new = [
    ['Notifications', '/activity/notification/index', 'user'],
    ['Stream', '/activity/stream/index', 'admin'],
    ['<i class="bi bi-trophy"></i> Scores', null, 'user', [
      ['Team Scores', '/activity/team-score/index', 'admin'],
      ['Player Scores', '/activity/player-score/index', 'admin'],
      ['Player Monthly Scores', '/activity/player-score-monthly/index', 'user'],
    ]],
    ['<i class="bi bi-bar-chart-line"></i> Progress', null, 'user', [
      ['Player vs Target Progress', '/activity/player-vs-target/index', 'user'],
      ['Target Player State', '/activity/target-player-state/index', 'user'],
      ['Headshots', '/activity/headshot/index', 'admin'],
      ['Player Treasures', '/activity/player-treasure/index', 'admin'],
      ['Player Findings', '/activity/player-finding/index', 'admin'],
      ['Player vs Challenge Progress', '/activity/player-vs-challenge/index', 'user'],
      ['Challenge Solvers', '/activity/challenge-solver/index', 'admin'],
      ['Player Question Answers', '/activity/player-question/index', 'admin'],
    ]],
    ['<i class="bi bi-file-earmark-text"></i> Writeups', null, 'user', [
      ['Writeups', '/activity/writeup/index', 'user'],
      ['Writeup Ratings', '/activity/writeup-rating/index', 'user'],
      ['Player Activated Writeups', '/activity/player-target-help/index', 'user'],
    ]],
    ['<i class="bi bi-shield-lock"></i> VPN', null, 'user', [
      ['Player VPN History', '/activity/player-vpn-history/index', 'user'],
      ['Player Bandwidth', '/activity/player-bandwidth/index', 'admin'],
      ['Player Target Traffic', '/activity/player-target-traffic/index', 'admin'],
      ['Spin History', '/activity/spin-history/index', 'user'],
      ['Player Disconnect History', '/activity/player-disconnect-queue-history/index', 'user'],
    ]],
    ['<i class="bi bi-list-ol"></i> Queues', null, 'user', [
      ['Spin Queue', '/activity/spin-queue/index', 'user'],
      ['Player Disconnect Queue', '/activity/player-disconnect-queue/index', 'user'],
    ]],
    ['<i class="bi bi-hdd-network"></i> WS Server', null, 'admin', [
      ['WS Tokens', '/activity/ws-token/index', 'admin'],
      ['WS Token History', '/activity/ws-token-history/index', 'admin'],
    ]],
    ['<i class="bi bi-person-lines-fill"></i> Player Related', null, 'admin', [
      ['Player Hints', '/activity/player-hint/index', 'admin'],
      ['Player Badges', '/activity/player-badge/index', 'admin'],
      ['Player Counters NF', '/activity/player-counter-nf/index', 'user'],
    ]],
    ['<i class="bi bi-life-preserver"></i> Support', null, 'user', [
      ['Reports', '/activity/report/index', 'user'],
      ['Inquiries', '/activity/inquiry/index', 'admin'],
      ['Sessions', '/activity/session/index', 'admin'],
    ]],
  ];

  /**
   * @var array the items before this migration, to go back
   */
  public $old = [
    ['Notifications', '/activity/notification/index', 'user'],
    ['Stream', '/activity/stream/index', 'admin'],
    ['Team Scores', '/activity/team-score/index', 'admin'],
    ['Player Scores', '/activity/player-score/index', 'admin'],
    ['Player vs Target Progress', '/activity/player-vs-target/index', 'user'],
    ['Target Player State', '/activity/target-player-state/index', 'user'],
    ['Player vs Challenge Progress', '/activity/player-vs-challenge/index', 'user'],
    ['Headshots', '/activity/headshot/index', 'admin'],
    ['Challenge Solvers', '/activity/challenge-solver/index', 'admin'],
    ['Writeups', '/activity/writeup/index', 'user'],
    ['Writeup Ratings', '/activity/writeup-rating/index', 'user'],
    ['Player Activated Writeups', '/activity/player-target-help/index', 'user'],
    ['WS Tokens', '/activity/ws-token/index', 'admin'],
    ['WS Token History', '/activity/ws-token-history/index', 'admin'],
    ['Reports', '/activity/report/index', 'user'],
    ['Inquiries', '/activity/inquiry/index', 'admin'],
    ['Sessions', '/activity/session/index', 'admin'],
    ['<div class="dropdown-header">Pending</div>', null, 'admin'],
    ['Spin Queue', '/activity/spin-queue/index', 'user'],
    ['Player Disconnect Queue', '/activity/player-disconnect-queue/index', 'user'],
    ['<div class="dropdown-header">VPN</div>', null, 'admin', [
      ['Player VPN History', '/activity/player-vpn-history/index', 'user'],
      ['Player Bandwidth', '/activity/player-bandwidth/index', 'admin'],
      ['Spin History', '/activity/spin-history/index', 'user'],
      ['Player Disconnect History', '/activity/player-disconnect-queue-history/index', 'user'],
    ]],
    ['<div class="dropdown-header">Statistical</div>', null, 'admin'],
    ['Player Monthly Scores', '/activity/player-score-monthly/index', 'user'],
    ['Player Counters NF', '/activity/player-counter-nf/index', 'user'],
    ['<div class="dropdown-header">Player Related</div>', null, 'admin'],
    ['Player Hints', '/activity/player-hint/index', 'admin'],
    ['Player Question Answers', '/activity/player-question/index', 'admin'],
    ['Player Badges', '/activity/player-badge/index', 'admin'],
    ['Player Treasures', '/activity/player-treasure/index', 'admin'],
    ['Player Findings', '/activity/player-finding/index', 'admin'],
    ['WS Token History', '/activity/ws-token-history/index', 'admin'],
    ['Player Target Traffic', '/activity/player-target-traffic/index', 'admin'],
  ];

  /**
   * Inserts the items under the parent, the position in the list is the sort order
   */
  protected function insertItems($parentId, array $items)
  {
    foreach ($items as $order => $item) {
      $this->insert('mui_menu', [
        'label' => $item[0],
        'url' => $item[1],
        'parent_id' => $parentId,
        'sort_order' => $order,
        'visibility' => $item[2],
        'enabled' => 1,
      ]);
      if (!empty($item[3])) {
        $this->insertItems((int) $this->db->getLastInsertID(), $item[3]);
      }
    }
  }

  /**
   * Deletes the Activity menu (the foreign key removes its items) and creates it again with the items
   */
  protected function replace(array $items)
  {
    $row = $this->db->createCommand('SELECT id, sort_order, enabled FROM mui_menu WHERE parent_id IS NULL AND url = :url ORDER BY id LIMIT 1', [':url' => self::PARENT_URL])->queryOne();
    if ($row) {
      $this->delete('mui_menu', ['id' => $row['id']]);
    }
    $this->insert('mui_menu', [
      'label' => self::PARENT_LABEL,
      'url' => self::PARENT_URL,
      'parent_id' => null,
      'sort_order' => $row ? (int) $row['sort_order'] : 3,
      'visibility' => 'user',
      'enabled' => $row ? (int) $row['enabled'] : 1,
    ]);
    $this->insertItems((int) $this->db->getLastInsertID(), $items);
  }

  public function safeUp()
  {
    $this->replace($this->new);
  }

  public function safeDown()
  {
    $this->replace($this->old);
  }
}
