<?php

use yii\db\Migration;

/**
 * Handles the creation of table `audit_pair`.
 * The sessions of one player on one target merged and analyzed as one (ctf-audit `--merge`),
 * written by `backend audit/import`. A restart of a target destroys it and creates it again, so
 * one attempt is cut into several bundles.
 */
class m261211_100000_create_audit_pair_table extends Migration
{
  public function safeUp()
  {
    $text = function () {
      return $this->db->getSchema()->createColumnSchemaBuilder('MEDIUMTEXT')->null();
    };
    $this->createTable('{{%audit_pair}}', [
      'id' => $this->primaryKey(),
      'player_id' => $this->integer(10)->unsigned()->notNull(),
      'target_id' => $this->integer(11)->notNull(),
      'sessions' => $this->smallInteger()->unsigned()->notNull()->defaultValue(0),
      'started_at' => $this->dateTime()->null(),
      'ended_at' => $this->dateTime()->null(),
      'score' => $this->smallInteger()->null(),
      'verdict' => $this->string(16)->null(),
      // set by the moderator, a merge again leaves it as it is
      'review_status' => $this->string(16)->notNull()->defaultValue('unreviewed'),
      'evidence' => $this->text()->null(),
      'features' => $text(),
      'story' => $text(),
      'summary' => $text(),
      // a session of the pair changed, `audit/import` merges it again
      'stale' => $this->boolean()->notNull()->defaultValue(0),
      'analyzed_at' => $this->dateTime()->null(),
      // the newest session in the last merge, and the one that was the newest when a moderator set the review status
      'merged_session_id' => $this->integer(11)->null(),
      'reviewed_session_id' => $this->integer(11)->null(),
    ]);
    $this->createIndex('idx-audit_pair-player_target', '{{%audit_pair}}', ['player_id', 'target_id'], true);
    $this->createIndex('idx-audit_pair-target_id', '{{%audit_pair}}', 'target_id');
    $this->addForeignKey('fk-audit_pair-player_id', '{{%audit_pair}}', 'player_id', 'player', 'id', 'CASCADE', 'CASCADE');
    $this->addForeignKey('fk-audit_pair-target_id', '{{%audit_pair}}', 'target_id', 'target', 'id', 'CASCADE', 'CASCADE');
  }

  public function safeDown()
  {
    $this->dropTable('{{%audit_pair}}');
  }
}
