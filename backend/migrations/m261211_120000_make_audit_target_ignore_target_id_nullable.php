<?php

use yii\db\Migration;

/**
 * An entry of the audit ignore list with no target applies to every target.
 * An entry can have a description, the exe (the binary that ran) and the uid (the user that ran it)
 * that an exec must have to match.
 */
class m261211_120000_make_audit_target_ignore_target_id_nullable extends Migration
{
  public function safeUp()
  {
    $this->alterColumn('{{%audit_target_ignore}}', 'target_id', $this->integer(11)->null());
    $this->addColumn('{{%audit_target_ignore}}', 'description', $this->string(255)->null()->after('regex'));
    $this->addColumn('{{%audit_target_ignore}}', 'exe', $this->string(255)->null()->after('description'));
    $this->addColumn('{{%audit_target_ignore}}', 'uid', $this->integer(11)->null()->after('exe'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%audit_target_ignore}}', 'uid');
    $this->dropColumn('{{%audit_target_ignore}}', 'exe');
    $this->dropColumn('{{%audit_target_ignore}}', 'description');
    $this->delete('{{%audit_target_ignore}}', ['target_id' => null]);
    $this->alterColumn('{{%audit_target_ignore}}', 'target_id', $this->integer(11)->notNull());
  }
}
