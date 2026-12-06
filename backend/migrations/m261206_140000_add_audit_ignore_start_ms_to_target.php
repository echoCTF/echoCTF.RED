<?php

use yii\db\Migration;

class m261206_140000_add_audit_ignore_start_ms_to_target extends Migration
{
  public function safeUp()
  {
    // milliseconds from the first exec of an audit session that the analysis leaves out, the startup of the container
    $this->addColumn('{{%target}}', 'audit_ignore_start_ms', $this->integer()->unsigned()->notNull()->defaultValue(0)->after('first_headshot_points'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%target}}', 'audit_ignore_start_ms');
  }
}
