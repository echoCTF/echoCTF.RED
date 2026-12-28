<?php

use yii\db\Migration;

/**
 * The commands of a merged session that are also in a writeup of its target.
 */
class m261228_120000_add_writeup_matches_to_audit_pair extends Migration
{
  public function safeUp()
  {
    $this->execute("ALTER TABLE audit_pair ADD COLUMN writeup_matches MEDIUMTEXT DEFAULT NULL AFTER commands");
  }

  public function safeDown()
  {
    $this->execute("ALTER TABLE audit_pair DROP COLUMN writeup_matches");
  }
}
