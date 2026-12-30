<?php

use yii\db\Migration;

/**
 * The sessions queued in the moderator interface to be analyzed again by `backend audit/import`.
 */
class m261230_100100_add_reanalyze_to_audit_session extends Migration
{
  public function safeUp()
  {
    $this->execute("ALTER TABLE audit_session ADD COLUMN reanalyze TINYINT(1) NOT NULL DEFAULT 0");
  }

  public function safeDown()
  {
    $this->execute("ALTER TABLE audit_session DROP COLUMN reanalyze");
  }
}
