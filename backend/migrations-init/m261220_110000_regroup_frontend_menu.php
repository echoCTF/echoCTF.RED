<?php

use yii\db\Migration;

/**
 * Replaces the "Frontend" menu and all of its items with a grouped version.
 *
 * The Frontend parent is deleted (the foreign key on `parent_id` removes its
 * whole tree) and created again, with the same `sort_order` and `enabled`
 * values, together with the submenus below. The submenus are entries without
 * a url that hold their items.
 *
 * Players: Players, Profiles, Player Metadata, Player Last, Player Relations, Player Spins, Players Audit
 * Credentials: Player Tokens, Player Tokens History, Player SSL, Certificate Revocation List
 * Teams: Teams, Team Players, Team Invites, Teams Audit
 * Restrictions: Banned Players, Player Suspensions, Grouping Filters, Grouping Limits, Player Bandwidth Exclusions
 */
class m261220_110000_regroup_frontend_menu extends Migration
{
  const PARENT_URL = '/frontend/default/index';
  const PARENT_LABEL = '<i class="bi bi-people-fill"></i> Frontend';

  /**
   * @var array the new items, each one is [label, url, visibility, children]
   */
  public $new = [
    ['<i class="bi bi-person-vcard"></i> Players', null, 'user', [
      ['Players', '/frontend/player/index', 'user'],
      ['Profiles', '/frontend/profile/index', 'user'],
      ['Player Metadata', '/frontend/player-metadata/index', 'user'],
      ['Player Last', '/frontend/player-last/index', 'user'],
      ['Player Relations', '/frontend/player-relation/index', 'user'],
      ['Player Spins', '/frontend/player-spin/index', 'user'],
      ['Players Audit', '/frontend/player-audit/index', 'user'],
    ]],
    ['<i class="bi bi-key"></i> Credentials', null, 'user', [
      ['Player Tokens', '/frontend/player-token/index', 'user'],
      ['Player Tokens History', '/frontend/player-token-history/index', 'user'],
      ['Player SSL', '/frontend/player-ssl/index', 'user'],
      ['Certificate Revocation List', '/frontend/crl/index', 'user'],
    ]],
    ['<i class="bi bi-people"></i> Teams', null, 'user', [
      ['Teams', '/frontend/team/index', 'user'],
      ['Team Players', '/frontend/teamplayer/index', 'user'],
      ['Team Invites', '/frontend/team-invite/index', 'user'],
      ['Teams Audit', '/frontend/team-audit/index', 'user'],
    ]],
    ['<i class="bi bi-ban"></i> Restrictions', null, 'user', [
      ['Banned Players', '/frontend/banned-player/index', 'user'],
      ['Player Suspensions', '/frontend/player-suspend/index', 'admin'],
      ['Grouping Filters', '/frontend/grouping-filter/index', 'admin'],
      ['Grouping Limits', '/frontend/grouping-limit/index', 'admin'],
      ['Player Bandwidth Exclusions', '/frontend/player-bandwidth-exclusion/index', 'admin'],
    ]],
  ];

  /**
   * @var array the items before this migration, to go back
   */
  public $old = [
    ['Players', '/frontend/player/index', 'user'],
    ['Profiles', '/frontend/profile/index', 'user'],
    ['Player Metadata', '/frontend/player-metadata/index', 'user'],
    ['Player Tokens', '/frontend/player-token/index', 'user'],
    ['Player Tokens History', '/frontend/player-token-history/index', 'user'],
    ['Player Last', '/frontend/player-last/index', 'user'],
    ['Player SSL', '/frontend/player-ssl/index', 'user'],
    ['Player Spins', '/frontend/player-spin/index', 'user'],
    ['Player Relations', '/frontend/player-relation/index', 'user'],
    ['Players Audit', '/frontend/player-audit/index', 'user'],
    ['<div class="dropdown-divider"></div>', null, 'admin'],
    ['Teams', '/frontend/team/index', 'user'],
    ['Team Players', '/frontend/teamplayer/index', 'user'],
    ['Team Invites', '/frontend/team-invite/index', 'user'],
    ['Teams Audit', '/frontend/team-audit/index', 'user'],
    ['Banned Players', '/frontend/banned-player/index', 'user'],
    ['<div class="dropdown-divider"></div>', null, 'admin'],
    ['Certificate Revocation List', '/frontend/crl/index', 'user'],
    ['Player Bandwidth Exclusions', '/frontend/player-bandwidth-exclusion/index', 'admin'],
    ['Grouping Filters', '/frontend/grouping-filter/index', 'admin'],
    ['Grouping Limits', '/frontend/grouping-limit/index', 'admin'],
    ['Player Suspensions', '/frontend/player-suspend/index', 'admin'],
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
   * Deletes the Frontend menu (the foreign key removes its items) and creates it again with the items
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
      'sort_order' => $row ? (int) $row['sort_order'] : 6,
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
