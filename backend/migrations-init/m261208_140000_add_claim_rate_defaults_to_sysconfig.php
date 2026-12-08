<?php

use yii\db\Migration;

/**
 * Adds default values for the flag submission rate limit sysconfig keys.
 * Keys that already exist are left as they are.
 */
class m261208_140000_add_claim_rate_defaults_to_sysconfig extends Migration
{
  const DEFAULTS = [
    // submissions allowed per window
    'claim_rate_limit' => '5',
    // window in seconds
    'claim_rate_window' => '10',
    // points taken from a player going over the limit, 0 only refuses the submissions
    'claim_rate_penalty' => '0',
  ];

  public function safeUp()
  {
    foreach (self::DEFAULTS as $id => $val) {
      $exists = (new \yii\db\Query())->from('sysconfig')->where(['id' => $id])->exists($this->db);
      if (!$exists) {
        $this->insert('sysconfig', ['id' => $id, 'val' => $val]);
      }
    }
  }

  public function safeDown()
  {
    foreach (array_keys(self::DEFAULTS) as $id) {
      $this->delete('sysconfig', ['id' => $id]);
    }
  }
}
