<?php

use yii\db\Migration;

/**
 * Adds the "Groupings" submenu under the "Frontend" menu parent, with the
 * Groupings page and the grouping pages of the "Restrictions" submenu.
 */
class m261223_100300_add_menu_item_grouping_to_frontend_parent extends Migration
{
  public $parentLabel = '<i class="bi bi-people-fill"></i> Frontend';
  public $restrictionsLabel = '<i class="bi bi-ban"></i> Restrictions';
  public $submenuLabel = '<i class="bi bi-diagram-3"></i> Groupings';
  public $itemLabel = 'Groupings';
  public $itemUrl = '/frontend/grouping/index';
  /**
   * @var array urls moved from Restrictions, with their sort order there
   */
  public $moved = [
    '/frontend/grouping-filter/index' => 2,
    '/frontend/grouping-limit/index' => 3,
  ];

  public function safeUp()
  {
    $frontend = $this->menuId(['parent_id' => null], $this->parentLabel);

    $this->insert('mui_menu', [
      'label' => $this->submenuLabel,
      'url' => null,
      'visibility' => 'admin',
      'parent_id' => $frontend,
      'sort_order' => (new \yii\db\Query())->from('mui_menu')->where(['parent_id' => $frontend])->count(),
      'enabled' => 1,
    ]);
    $submenu = $this->menuId(['parent_id' => $frontend], $this->submenuLabel);

    $this->insert('mui_menu', [
      'label' => $this->itemLabel,
      'url' => $this->itemUrl,
      'visibility' => 'admin',
      'parent_id' => $submenu,
      'sort_order' => 0,
      'enabled' => 1,
    ]);

    $order = 1;
    foreach (array_keys($this->moved) as $url) {
      $this->update('mui_menu', ['parent_id' => $submenu, 'sort_order' => $order++], ['url' => $url]);
    }
  }

  public function safeDown()
  {
    $frontend = $this->menuId(['parent_id' => null], $this->parentLabel);
    $restrictions = $this->menuId(['parent_id' => $frontend], $this->restrictionsLabel);
    foreach ($this->moved as $url => $order) {
      $this->update('mui_menu', ['parent_id' => $restrictions, 'sort_order' => $order], ['url' => $url]);
    }
    $this->delete('mui_menu', ['url' => $this->itemUrl]);
    $this->delete('mui_menu', ['parent_id' => $frontend, 'label' => $this->submenuLabel]);
  }

  protected function menuId(array $condition, $label)
  {
    $id = (new \yii\db\Query())->select('id')->from('mui_menu')->where($condition)->andWhere(['label' => $label])->scalar();
    if (!$id) {
      throw new \yii\base\Exception('Menu "' . $label . '" not found, fix lookup.');
    }
    return $id;
  }
}
