<?php

use yii\db\Migration;

/**
 * Replaces the "Settings" menu and all of its items with a grouped version.
 *
 * The Settings parent is deleted (the foreign key on `parent_id` removes its
 * whole tree) and created again, with the same `sort_order` and `enabled`
 * values, together with the submenus below. The submenus are entries without
 * a url that hold their items.
 *
 * Player settings: Avatars, Experience, Countries, Languages
 * Routes: URL Routes, Disabled Routes, Player Disabled Routes
 * System: Banned MX Servers, OpenVPN, VPN IP Whitelist, MUI Menu
 * Configuration: Sysconfigs, Configure
 * Users
 */
class m261220_110200_regroup_settings_menu extends Migration
{
  const PARENT_URL = '/settings';
  const PARENT_LABEL = '<i class="bi bi-house-gear-fill"></i> Settings';

  /**
   * @var array the new items, each one is [label, url, visibility, children]
   */
  public $new = [
    ['<i class="bi bi-person-gear"></i> Player settings', null, 'user', [
      ['Avatars', '/settings/avatar/index', 'user'],
      ['Experience', '/settings/experience/index', 'user'],
      ['Countries', '/settings/country/index', 'admin'],
      ['Languages', '/settings/language/index', 'admin'],
    ]],
    ['<i class="bi bi-signpost-split"></i> Routes', null, 'admin', [
      ['URL Routes', '/settings/url-route/index', 'admin'],
      ['Disabled Routes', '/settings/disabled-route/index', 'admin'],
      ['Player Disabled Routes', '/settings/player-disabledroute/index', 'admin'],
    ]],
    ['<i class="bi bi-hdd-stack"></i> System', null, 'admin', [
      ['Banned MX Servers', '/settings/banned-mx-server/index', 'admin'],
      ['OpenVPN', '/settings/openvpn/index', 'admin'],
      ['VPN IP Whitelist', '/settings/vpn-ip-whitelist/index', 'admin'],
      ['MUI Menu', '/menu/index', 'admin'],
    ]],
    ['<i class="bi bi-sliders"></i> Configuration', null, 'admin', [
      ['Sysconfigs', '/settings/sysconfig/index', 'admin'],
      ['Configure', '/settings/sysconfig/configure', 'admin'],
    ]],
    ['Users', '/settings/user/index', 'admin'],
  ];

  /**
   * @var array the items before this migration, to go back
   */
  public $old = [
    ['<div class="dropdown-header">Player settings</div>', null, 'admin'],
    ['Avatars', '/settings/avatar/index', 'user'],
    ['Experience', '/settings/experience/index', 'user'],
    ['Countries', '/settings/country/index', 'admin'],
    ['Languages', '/settings/language/index', 'admin'],
    ['<div class="dropdown-header">System settings</div>', null, 'admin'],
    ['URL Routes', '/settings/url-route/index', 'admin'],
    ['Disabled Routes', '/settings/disabled-route/index', 'admin'],
    ['Player Disabled Routes', '/settings/player-disabledroute/index', 'admin'],
    ['Banned MX Servers', '/settings/banned-mx-server/index', 'admin'],
    ['OpenVPN', '/settings/openvpn/index', 'admin'],
    ['MUI Menu', '/menu/index', 'admin'],
    ['<div class="dropdown-header">Configuration</div>', null, 'admin'],
    ['Sysconfigs', '/settings/sysconfig/index', 'admin'],
    ['Configure', '/settings/sysconfig/configure', 'admin'],
    ['<div class="dropdown-header">Backend</div>', null, 'admin'],
    ['Users', '/settings/user/index', 'admin'],
    ['VPN IP Whitelist', '/settings/vpn-ip-whitelist/index', 'admin'],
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
   * Deletes the Settings menu (the foreign key removes its items) and creates it again with the items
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
      'sort_order' => $row ? (int) $row['sort_order'] : 9,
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
