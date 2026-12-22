<?php

use yii\db\Migration;

class m261222_100000_add_ws_connected_players_menu_item extends Migration
{
  const URL = '/activity/ws-player/index';

  public function safeUp()
  {
    $parentId = (new \yii\db\Query())
      ->select('id')
      ->from('mui_menu')
      ->where(['label' => '<i class="bi bi-hdd-network"></i> WS Server'])
      ->scalar($this->db);

    $sortOrder = (new \yii\db\Query())
      ->from('mui_menu')
      ->where(['parent_id' => $parentId])
      ->count('*', $this->db);

    $this->insert('mui_menu', [
      'label' => 'WS Connected Players',
      'url' => self::URL,
      'parent_id' => $parentId,
      'sort_order' => $sortOrder,
      'visibility' => 'admin',
      'enabled' => 1,
    ]);
  }

  public function safeDown()
  {
    $this->delete('mui_menu', ['url' => self::URL]);
  }
}
