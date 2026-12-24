<?php

use yii\db\Migration;

class m261223_110300_add_community_url_routes extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->upsert('url_route', ['source' => 'subscription/community', 'destination' => 'subscription/perk/community', 'weight' => 728], true);
    $this->upsert('url_route', ['source' => 'join/<token>', 'destination' => 'subscription/invite/join', 'weight' => 729], true);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->delete('url_route', ['source' => ['subscription/community', 'join/<token>']]);
  }
}
