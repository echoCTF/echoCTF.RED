<?php

use yii\db\Migration;

/**
 * The kinds of evidence of a merged session and the number of its commands, for the review queue.
 * The existing pairs are filled from their features. Their analysis counted the lines of a shell handler apart,
 * so these are added to the commands.
 */
class m261228_100000_add_evidence_types_to_audit_pair extends Migration
{
  public function safeUp()
  {
    $this->execute("ALTER TABLE audit_pair ADD COLUMN evidence_types VARCHAR(255) DEFAULT NULL AFTER evidence");
    $this->execute("UPDATE audit_pair SET evidence_types=NULLIF(LEFT(REPLACE(REPLACE(TRIM(BOTH ',' FROM REPLACE(REPLACE(CONCAT(',', REGEXP_REPLACE(JSON_EXTRACT(features, '$.evidence_kinds'), '[^a-z_,]', ''), ','), ',none,', ','), ',think,think,', ',think,')), ',', ', '), '_', ' '), 255), '')");
    $this->execute("ALTER TABLE audit_pair ADD COLUMN commands INT DEFAULT NULL AFTER evidence_types");
    $this->execute("UPDATE audit_pair SET commands=JSON_VALUE(features, '$.cmds.n_cmds') + COALESCE(JSON_VALUE(features, '$.handler.n'), 0)");
  }

  public function safeDown()
  {
    $this->execute("ALTER TABLE audit_pair DROP COLUMN IF EXISTS commands");
    $this->execute("ALTER TABLE audit_pair DROP COLUMN evidence_types");
  }
}
