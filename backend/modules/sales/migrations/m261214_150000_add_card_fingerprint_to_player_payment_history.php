<?php

use yii\db\Migration;

/**
 * The Stripe card fingerprint of each payment, the same card has the same
 * fingerprint on every account that pays with it.
 */
class m261214_150000_add_card_fingerprint_to_player_payment_history extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%player_payment_history}}', 'card_fingerprint', $this->string(64)->null()->defaultValue(null));
    $this->createIndex('idx-player_payment_history-card_fingerprint', '{{%player_payment_history}}', 'card_fingerprint');
  }

  public function safeDown()
  {
    $this->dropIndex('idx-player_payment_history-card_fingerprint', '{{%player_payment_history}}');
    $this->dropColumn('{{%player_payment_history}}', 'card_fingerprint');
  }
}
