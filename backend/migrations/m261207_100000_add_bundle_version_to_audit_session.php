<?php

use yii\db\Migration;

class m261207_100000_add_bundle_version_to_audit_session extends Migration
{
  public function safeUp()
  {
    // layout version of the ctf-audit bundle (meta.json bundle_version), `audit/import` stores 1 for bundles that have none, NULL stays on rows imported before this column existed
    $this->addColumn('{{%audit_session}}', 'bundle_version', $this->smallInteger()->unsigned()->null()->after('bundle'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%audit_session}}', 'bundle_version');
  }
}
