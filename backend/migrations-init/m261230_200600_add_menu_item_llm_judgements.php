<?php

use yii\db\Migration;

/**
 * Adds the LLM Judgements page under the "Audit" submenu.
 */
class m261230_200600_add_menu_item_llm_judgements extends Migration
{
  public $parentLabel = 'Audit';
  public $itemLabel = 'LLM Judgements';
  public $itemUrl = '/llm/audit-session-judgement/index';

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
      ->max('sort_order') + 1;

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
