<?php

use yii\db\Migration;

/**
 * Handles the creation of table `llm_provider`.
 * One row is one model of one LLM provider. disable_thinking 1 asks it for an answer without thinking first,
 * parameters is a JSON object with any other fields to add to its requests, prompt is what it is told to do.
 * llm_provider_id of audit_session and audit_pair is the provider that `backend audit/judge` asks about a session or a merged session, null when it is not queued.
 */
class m261230_200000_create_llm_provider_table extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%llm_provider}}', [
      'id' => $this->primaryKey(),
      'name' => $this->string(255)->notNull(),
      'type' => $this->string(32)->notNull(),
      'base_url' => $this->string(255)->null(),
      'api_key' => $this->string(255)->null(),
      'model' => $this->string(255)->notNull(),
      'context_tokens' => $this->integer(10)->unsigned()->notNull(),
      'max_output_tokens' => $this->integer(10)->unsigned()->notNull(),
      'timeout' => $this->integer(10)->unsigned()->notNull(),
      'disable_thinking' => $this->boolean()->notNull()->defaultValue(0),
      'parameters' => $this->text()->null(),
      'prompt' => $this->text()->notNull(),
      'enabled' => $this->boolean()->notNull()->defaultValue(1),
    ]);
    $this->createIndex('idx-llm_provider-name', '{{%llm_provider}}', 'name', true);
    $this->addColumn('{{%audit_session}}', 'llm_provider_id', $this->integer(11)->null());
    $this->addForeignKey('fk-audit_session-llm_provider_id', '{{%audit_session}}', 'llm_provider_id', '{{%llm_provider}}', 'id', 'SET NULL', 'CASCADE');
    $this->addColumn('{{%audit_pair}}', 'llm_provider_id', $this->integer(11)->null());
    $this->addForeignKey('fk-audit_pair-llm_provider_id', '{{%audit_pair}}', 'llm_provider_id', '{{%llm_provider}}', 'id', 'SET NULL', 'CASCADE');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropForeignKey('fk-audit_pair-llm_provider_id', '{{%audit_pair}}');
    $this->dropColumn('{{%audit_pair}}', 'llm_provider_id');
    $this->dropForeignKey('fk-audit_session-llm_provider_id', '{{%audit_session}}');
    $this->dropColumn('{{%audit_session}}', 'llm_provider_id');
    $this->dropTable('{{%llm_provider}}');
  }
}
