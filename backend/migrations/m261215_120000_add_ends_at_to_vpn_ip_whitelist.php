<?php

use yii\db\Migration;

/**
 * Adds `ends_at` to `{{%vpn_ip_whitelist}}`. NULL means the entry never expires,
 * an entry with a date stops exempting the network from the VPN IP limit
 * once the date has passed.
 */
class m261215_120000_add_ends_at_to_vpn_ip_whitelist extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->addColumn('{{%vpn_ip_whitelist}}', 'ends_at', $this->datetime()->null()->after('description'));
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropColumn('{{%vpn_ip_whitelist}}', 'ends_at');
  }
}
