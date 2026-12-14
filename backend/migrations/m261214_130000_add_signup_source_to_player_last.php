<?php

use yii\db\Migration;

/**
 * Where a player came from when registering, taken from the src parameter of
 * the registration link (eg /register?src=hackmex). Empty for organic registrations.
 */
class m261214_130000_add_signup_source_to_player_last extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%player_last}}', 'signup_source', $this->string(64)->null()->defaultValue(null)->after('signup_ip'));
    $this->createIndex('idx-player_last-signup_source', '{{%player_last}}', 'signup_source');
  }

  public function safeDown()
  {
    $this->dropIndex('idx-player_last-signup_source', '{{%player_last}}');
    $this->dropColumn('{{%player_last}}', 'signup_source');
  }
}
