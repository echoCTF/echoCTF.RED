<?php

use yii\db\Migration;

/**
 * Adds the Audit Ignore List page under the "Moderation" menu parent.
 */
class m261206_120000_add_menu_item_audit_ignore_list_to_moderation_parent extends Migration
{
  public $parentLabel = 'Moderation';
  public $label = 'Audit Ignore List';
  public $url = '/moderation/audit-ignore/index';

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
