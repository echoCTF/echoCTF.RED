<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_session_judgement`.
 * What an LLM answered when a moderator asked it to judge an audit session or a merged session, written by `backend audit/judge`.
 */
class m261230_200200_create_audit_session_judgement_table extends Migration
{
  public function safeUp()
  {
    $this->execute("CREATE TABLE audit_session_judgement (
      id INT(11) NOT NULL AUTO_INCREMENT,
      audit_session_id INT(11) DEFAULT NULL,
      audit_pair_id INT(11) DEFAULT NULL,
      provider_name VARCHAR(255) NOT NULL,
      model VARCHAR(255) NOT NULL,
      verdict VARCHAR(16) DEFAULT NULL,
      reasoning TEXT DEFAULT NULL,
      error TEXT DEFAULT NULL,
      created_at DATETIME NOT NULL,
      PRIMARY KEY (id),
      KEY `idx-audit_session_judgement-audit_session_id` (audit_session_id),
      KEY `idx-audit_session_judgement-audit_pair_id` (audit_pair_id),
      CONSTRAINT `fk-audit_session_judgement-audit_session_id` FOREIGN KEY (audit_session_id) REFERENCES audit_session (id) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk-audit_session_judgement-audit_pair_id` FOREIGN KEY (audit_pair_id) REFERENCES audit_pair (id) ON DELETE CASCADE ON UPDATE CASCADE
    )");
  }

  public function safeDown()
  {
    $this->execute("DROP TABLE audit_session_judgement");
  }
}
