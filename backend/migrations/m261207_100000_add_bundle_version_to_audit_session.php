<?php

use yii\db\Migration;

class m261207_100000_add_bundle_version_to_audit_session extends Migration
{
  public function safeUp()
  {
    // layout version of the ctf-audit bundle (meta.json bundle_version), bundles that carry no version are version 1
    $this->addColumn('{{%audit_session}}', 'bundle_version', $this->smallInteger()->unsigned()->notNull()->defaultValue(1)->after('bundle'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%audit_session}}', 'bundle_version');
  }
}
