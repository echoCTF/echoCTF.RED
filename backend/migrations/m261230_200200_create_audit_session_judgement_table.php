<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_session_judgement`.
 * What an LLM answered when a moderator asked it to judge an audit session or a merged session, written by `backend audit/judge`.
 * duration is the seconds the requests to the LLM took.
 */
class m261230_200200_create_audit_session_judgement_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%audit_session_judgement}}', [
      'id' => $this->primaryKey(),
      'audit_session_id' => $this->integer(11)->null(),
      'audit_pair_id' => $this->integer(11)->null(),
      'provider_name' => $this->string(255)->notNull(),
      'model' => $this->string(255)->notNull(),
      'verdict' => $this->string(16)->null(),
      'reasoning' => $this->text()->null(),
      'error' => $this->text()->null(),
      'duration' => $this->integer(10)->unsigned()->null(),
      'created_at' => $this->dateTime()->notNull(),
    ]);
    $this->createIndex('idx-audit_session_judgement-audit_session_id', '{{%audit_session_judgement}}', 'audit_session_id');
    $this->createIndex('idx-audit_session_judgement-audit_pair_id', '{{%audit_session_judgement}}', 'audit_pair_id');
    $this->addForeignKey('fk-audit_session_judgement-audit_session_id', '{{%audit_session_judgement}}', 'audit_session_id', '{{%audit_session}}', 'id', 'CASCADE', 'CASCADE');
    $this->addForeignKey('fk-audit_session_judgement-audit_pair_id', '{{%audit_session_judgement}}', 'audit_pair_id', '{{%audit_pair}}', 'id', 'CASCADE', 'CASCADE');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropTable('{{%audit_session_judgement}}');
  }
}
