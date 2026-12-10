<?php

use yii\db\Migration;

/**
 * Adds the Audit Merged Sessions page under the "Moderation" menu parent.
 */
class m261211_110000_add_menu_item_audit_pairs_to_moderation_parent extends Migration
{
  public $parentLabel = 'Moderation';
  public $label = 'Audit Merged Sessions';
  public $url = '/moderation/audit/pairs';

  public function safeUp()
  {
    $parentId = (new \yii\db\Query())
      ->select('id')
      ->from('mui_menu')
      ->where(['like', 'label', $this->parentLabel])
      ->andWhere(['parent_id' => null])
      ->scalar();

    if (!$parentId) {
      throw new \yii\base\Exception('Parent menu "' . $this->parentLabel . '" not found, fix lookup.');
    }

    $this->insert('mui_menu', [
      'label' => $this->label,
      'url' => $this->url,
      'visibility' => 'admin',
      'parent_id' => $parentId,
      'sort_order' => (new \yii\db\Query())->from('mui_menu')->where(['parent_id' => $parentId])->count(),
      'enabled' => 1,
    ]);
  }

  public function safeDown()
  {
    $this->delete('mui_menu', ['url' => $this->url]);
  }
}
