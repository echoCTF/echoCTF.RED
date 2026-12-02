<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_session`.
 * One row per ctf-audit session bundle, filled by `backend audit/import`.
 */
class m261202_100000_create_audit_session_table extends Migration
{
  public function safeUp()
  {
    $this->createTable('{{%audit_session}}', [
      'id' => $this->primaryKey(),
      'bundle' => $this->string(255)->notNull(),
      'player_id' => $this->integer(10)->unsigned()->null(),
      'target_id' => $this->integer(11)->null(),
      'started_at' => $this->dateTime()->null(),
      'ended_at' => $this->dateTime()->null(),
      'score' => $this->smallInteger()->null(),
      'verdict' => $this->string(16)->null(),
      'evidence' => $this->text()->null(),
      'features' => $this->db->getSchema()->createColumnSchemaBuilder('MEDIUMTEXT')->null(),
      'review_status' => $this->string(16)->notNull()->defaultValue('unreviewed'),
      'analyzed_at' => $this->dateTime()->null(),
    ]);
    $this->createIndex('idx-audit_session-bundle', '{{%audit_session}}', 'bundle', true);
    $this->createIndex('idx-audit_session-player_id', '{{%audit_session}}', 'player_id');
    $this->createIndex('idx-audit_session-target_id', '{{%audit_session}}', 'target_id');
    $this->addForeignKey('fk-audit_session-player_id', '{{%audit_session}}', 'player_id', 'player', 'id', 'SET NULL', 'CASCADE');
    $this->addForeignKey('fk-audit_session-target_id', '{{%audit_session}}', 'target_id', 'target', 'id', 'SET NULL', 'CASCADE');
  }

  public function safeDown()
  {
    $this->dropTable('{{%audit_session}}');
  }
}
