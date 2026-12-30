<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_match`.
 * What the sessions of more than one bundle show together, written by `backend audit/compare`.
 */
class m261230_100000_create_audit_match_table extends Migration
{
  public function safeUp()
  {
    $this->execute("CREATE TABLE audit_match (
      id INT(11) NOT NULL AUTO_INCREMENT,
      kind VARCHAR(16) NOT NULL,
      player_id INT(10) UNSIGNED NOT NULL,
      player_b_id INT(10) UNSIGNED DEFAULT NULL,
      target_id INT(11) DEFAULT NULL,
      bundles MEDIUMTEXT NOT NULL,
      nbundles SMALLINT(5) UNSIGNED NOT NULL DEFAULT 0,
      shared INT(10) UNSIGNED DEFAULT NULL,
      overlap TINYINT(3) UNSIGNED DEFAULT NULL,
      figures TEXT DEFAULT NULL,
      commands MEDIUMTEXT DEFAULT NULL,
      review_status VARCHAR(16) NOT NULL DEFAULT 'unreviewed',
      created_at DATETIME NOT NULL,
      updated_at DATETIME NOT NULL,
      PRIMARY KEY (id),
      KEY `idx-audit_match-key` (kind, player_id, player_b_id, target_id),
      KEY `idx-audit_match-review_status` (review_status),
      CONSTRAINT `fk-audit_match-player_id` FOREIGN KEY (player_id) REFERENCES player (id) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk-audit_match-player_b_id` FOREIGN KEY (player_b_id) REFERENCES player (id) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk-audit_match-target_id` FOREIGN KEY (target_id) REFERENCES target (id) ON DELETE CASCADE ON UPDATE CASCADE
    )");
  }

  public function safeDown()
  {
    $this->execute("DROP TABLE audit_match");
  }
}
