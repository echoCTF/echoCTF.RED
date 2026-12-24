<?php

use yii\db\Migration;

/**
 * Adds the Grouping Filter Requests page under the "Groupings" submenu.
 */
class m261224_100200_add_menu_item_grouping_filter_request_to_frontend_parent extends Migration
{
  public $parentLabel = '<i class="bi bi-diagram-3"></i> Groupings';
  public $itemLabel = 'Grouping Filter Requests';
  public $itemUrl = '/frontend/grouping-filter-request/index';

  public function safeUp()
  {
    $parentId = (new \yii\db\Query())
      ->select('id')
      ->from('mui_menu')
      ->where(['label' => $this->parentLabel, 'url' => null])
      ->scalar();

    if (!$parentId) {
      throw new \yii\base\Exception('Parent menu "' . $this->parentLabel . '" not found, fix lookup.');
    }

    $sortOrder = (new \yii\db\Query())
      ->from('mui_menu')
      ->where(['parent_id' => $parentId])
      ->count();

    $this->upsert('mui_menu', [
      'label' => $this->itemLabel,
      'url' => $this->itemUrl,
      'visibility' => 'admin',
      'parent_id' => $parentId,
      'sort_order' => $sortOrder,
      'enabled' => 1,
    ]);
  }

  public function safeDown()
  {
    $this->delete('mui_menu', [
      'url' => $this->itemUrl,
    ]);
  }
}
