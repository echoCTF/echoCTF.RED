<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_session_judgement`.
 * What an LLM answered when a moderator asked it to judge an audit session.
 */
class m261230_200200_create_audit_session_judgement_table extends Migration
{
  public function safeUp()
  {
    $this->execute("CREATE TABLE audit_session_judgement (
      id INT(11) NOT NULL AUTO_INCREMENT,
      audit_session_id INT(11) NOT NULL,
      provider_name VARCHAR(255) NOT NULL,
      model VARCHAR(255) NOT NULL,
      verdict VARCHAR(16) NOT NULL,
      reasoning TEXT NOT NULL,
      created_at DATETIME NOT NULL,
      PRIMARY KEY (id),
      KEY `idx-audit_session_judgement-audit_session_id` (audit_session_id),
      CONSTRAINT `fk-audit_session_judgement-audit_session_id` FOREIGN KEY (audit_session_id) REFERENCES audit_session (id) ON DELETE CASCADE ON UPDATE CASCADE
    )");
  }

  public function safeDown()
  {
    $this->execute("DROP TABLE audit_session_judgement");
  }
}
