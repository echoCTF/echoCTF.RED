<?php

use yii\db\Migration;

/**
 * Adds the Purged Audit Sessions page under the "Moderation" menu parent.
 */
class m261206_100100_add_menu_item_audit_purged_sessions_to_moderation_parent extends Migration
{
  public $parentLabel = 'Moderation';
  public $label = 'Purged Audit Sessions';
  public $url = '/moderation/audit-deleted/index';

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
