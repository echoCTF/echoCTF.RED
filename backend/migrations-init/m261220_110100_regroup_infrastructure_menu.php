<?php

use yii\db\Migration;

/**
 * Replaces the "Infrastructure" menu and all of its items with a grouped version.
 *
 * The Infrastructure parent is deleted (the foreign key on `parent_id` removes its
 * whole tree) and created again, with the same `sort_order` and `enabled`
 * values, together with the submenus below. The submenus are entries without
 * a url that hold their items.
 *
 * Targets: Targets, Ondemand, Target metadata, Variables, Volumes
 * Runtime: Target State, Target Instances, Target Instance Audit
 * Networks: Networks, Network Targets, Network Target Schedule, Network Players, Private Networks, Private Network Targets
 * Servers
 */
class m261220_110100_regroup_infrastructure_menu extends Migration
{
  const PARENT_URL = '/infrastructure/default/index';
  const PARENT_LABEL = '<i class="bi bi-hdd-network-fill"></i> Infrastructure';

  /**
   * @var array the new items, each one is [label, url, visibility, children]
   */
  public $new = [
    ['<i class="bi bi-bullseye"></i> Targets', null, 'admin', [
      ['Targets', '/infrastructure/target/index', 'admin'],
      ['Ondemand', '/infrastructure/target-ondemand/index', 'admin'],
      ['Target metadata', '/infrastructure/target-metadata/index', 'admin'],
      ['Variables', '/infrastructure/target-variable/index', 'admin'],
      ['Volumes', '/infrastructure/target-volume/index', 'admin'],
    ]],
    ['<i class="bi bi-cpu"></i> Runtime', null, 'admin', [
      ['Target State', '/infrastructure/target-state/index', 'admin'],
      ['Target Instances', '/infrastructure/target-instance/index', 'admin'],
      ['Target Instance Audit', '/infrastructure/target-instance-audit/index', 'admin'],
    ]],
    ['<i class="bi bi-diagram-3"></i> Networks', null, 'admin', [
      ['Networks', '/infrastructure/network/index', 'admin'],
      ['Network Targets', '/infrastructure/network-target/index', 'admin'],
      ['Network Target Schedule', '/infrastructure/network-target-schedule/index', 'admin'],
      ['Network Players', '/infrastructure/network-player/index', 'admin'],
      ['Private Networks', '/infrastructure/private-network/index', 'admin'],
      ['Private Network Targets', '/infrastructure/private-network-target/index', 'admin'],
    ]],
    ['Servers', '/infrastructure/server/index', 'admin'],
  ];

  /**
   * @var array the items before this migration, to go back
   */
  public $old = [
    ['Networks', '/infrastructure/network/index', 'admin'],
    ['Targets', '/infrastructure/target/index', 'admin'],
    ['Ondemand', '/infrastructure/target-ondemand/index', 'admin'],
    ['Target metadata', '/infrastructure/target-metadata/index', 'admin'],
    ['Target State', '/infrastructure/target-state/index', 'admin'],
    ['Target Instances', '/infrastructure/target-instance/index', 'admin'],
    ['Network Targets', '/infrastructure/network-target/index', 'admin'],
    ['Network Target Schedule', '/infrastructure/network-target-schedule/index', 'admin'],
    ['Network Players', '/infrastructure/network-player/index', 'admin'],
    ['Variables', '/infrastructure/target-variable/index', 'admin'],
    ['Volumes', '/infrastructure/target-volume/index', 'admin'],
    ['Servers', '/infrastructure/server/index', 'admin'],
    ['Private Networks', '/infrastructure/private-network/index', 'admin'],
    ['Private Network Targets', '/infrastructure/private-network-target/index', 'admin'],
    ['Target Instance Audit', '/infrastructure/target-instance-audit/index', 'admin'],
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
   * Deletes the Infrastructure menu (the foreign key removes its items) and creates it again with the items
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
      'sort_order' => $row ? (int) $row['sort_order'] : 7,
      'visibility' => 'admin',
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
