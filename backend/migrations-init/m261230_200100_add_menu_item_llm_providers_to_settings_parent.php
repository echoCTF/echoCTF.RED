<?php

use yii\db\Migration;

/**
 * Adds the LLM Providers page under the "Configuration" submenu.
 */
class m261230_200100_add_menu_item_llm_providers_to_settings_parent extends Migration
{
  public $parentLabel = '<i class="bi bi-sliders"></i> Configuration';
  public $itemLabel = 'LLM Providers';
  public $itemUrl = '/llm/provider/index';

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
