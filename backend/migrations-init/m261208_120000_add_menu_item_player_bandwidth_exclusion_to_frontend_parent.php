<?php

use yii\db\Migration;

class m261208_120000_add_menu_item_player_bandwidth_exclusion_to_frontend_parent extends Migration
{
  public $parentLabel = '<i class="bi bi-people-fill"></i> Frontend';
  public $itemLabel = 'Player Bandwidth Exclusions';
  public $itemUrl = '/frontend/player-bandwidth-exclusion/index';

  public function safeUp()
  {
    // this was a migration of backend/migrations before, so the item can already exist
    if ((new \yii\db\Query())->from('mui_menu')->where(['url' => $this->itemUrl])->exists()) {
      return;
    }

    $parentId = (new \yii\db\Query())
      ->select('id')
      ->from('mui_menu')
      ->where(['like', 'label', $this->parentLabel])
      ->andWhere(['parent_id' => null])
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
