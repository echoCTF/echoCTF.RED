<?php

use yii\db\Migration;

/**
 * An entry of the audit ignore list with no target applies to every target.
 * An entry can have a description.
 */
class m261211_120000_make_audit_target_ignore_target_id_nullable extends Migration
{
  public function safeUp()
  {
    $this->alterColumn('{{%audit_target_ignore}}', 'target_id', $this->integer(11)->null());
    $this->addColumn('{{%audit_target_ignore}}', 'description', $this->string(255)->null()->after('regex'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%audit_target_ignore}}', 'description');
    $this->delete('{{%audit_target_ignore}}', ['target_id' => null]);
    $this->alterColumn('{{%audit_target_ignore}}', 'target_id', $this->integer(11)->notNull());
  }
}
