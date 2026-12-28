<?php

use yii\db\Migration;

/**
 * The kinds of evidence of a merged session, for the list of the review queue.
 * The existing pairs are filled from the evidence_kinds of their features, the same way `audit/import` does it.
 */
class m261228_100000_add_evidence_types_to_audit_pair extends Migration
{
  public function safeUp()
  {
    $this->execute("ALTER TABLE audit_pair ADD COLUMN evidence_types VARCHAR(255) DEFAULT NULL AFTER evidence");
    $this->execute("UPDATE audit_pair SET evidence_types=NULLIF(LEFT(REPLACE(REPLACE(TRIM(BOTH ',' FROM REPLACE(REPLACE(CONCAT(',', REGEXP_REPLACE(JSON_EXTRACT(features, '$.evidence_kinds'), '[^a-z_,]', ''), ','), ',none,', ','), ',think,think,', ',think,')), ',', ', '), '_', ' '), 255), '')");
  }

  public function safeDown()
  {
    $this->execute("ALTER TABLE audit_pair DROP COLUMN evidence_types");
  }
}
