<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_target_ignore`.
 * Command lines `audit/import` leaves out when it analyzes the sessions of a target.
 */
class m261206_110000_create_audit_target_ignore_table extends Migration
{
  public function safeUp()
  {
    $this->createTable('{{%audit_target_ignore}}', [
      'id' => $this->primaryKey(),
      'target_id' => $this->integer(11)->notNull(),
      'command' => $this->text()->notNull(),
      'tree' => $this->boolean()->notNull()->defaultValue(false),
      'regex' => $this->boolean()->notNull()->defaultValue(false),
    ]);
    $this->createIndex('idx-audit_target_ignore-target_id', '{{%audit_target_ignore}}', 'target_id');
    $this->addForeignKey('fk-audit_target_ignore-target_id', '{{%audit_target_ignore}}', 'target_id', 'target', 'id', 'CASCADE', 'CASCADE');
  }

  public function safeDown()
  {
    $this->dropTable('{{%audit_target_ignore}}');
  }
}
