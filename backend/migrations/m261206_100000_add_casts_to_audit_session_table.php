<?php

use yii\db\Migration;

/**
 * Adds the number of replayable casts to `audit_session`, filled by `backend audit/import`.
 */
class m261206_100000_add_casts_to_audit_session_table extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%audit_session}}', 'casts', $this->smallInteger()->unsigned()->null()->after('score'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%audit_session}}', 'casts');
  }
}
