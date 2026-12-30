<?php

use yii\db\Migration;

/**
 * The provider that `backend audit/judge` asks about a session or a merged session, null when it is not queued.
 */
class m261230_200500_add_llm_provider_id_to_audit_session_and_audit_pair extends Migration
{
  public function safeUp()
  {
    $this->execute("ALTER TABLE audit_session ADD COLUMN llm_provider_id INT(11) DEFAULT NULL, ADD CONSTRAINT `fk-audit_session-llm_provider_id` FOREIGN KEY (llm_provider_id) REFERENCES llm_provider (id) ON DELETE SET NULL ON UPDATE CASCADE");
    $this->execute("ALTER TABLE audit_pair ADD COLUMN llm_provider_id INT(11) DEFAULT NULL, ADD CONSTRAINT `fk-audit_pair-llm_provider_id` FOREIGN KEY (llm_provider_id) REFERENCES llm_provider (id) ON DELETE SET NULL ON UPDATE CASCADE");
  }

  public function safeDown()
  {
    $this->execute("ALTER TABLE audit_pair DROP FOREIGN KEY `fk-audit_pair-llm_provider_id`, DROP COLUMN llm_provider_id");
    $this->execute("ALTER TABLE audit_session DROP FOREIGN KEY `fk-audit_session-llm_provider_id`, DROP COLUMN llm_provider_id");
  }
}
