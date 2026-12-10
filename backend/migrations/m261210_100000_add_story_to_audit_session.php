<?php

use yii\db\Migration;

class m261210_100000_add_story_to_audit_session extends Migration
{
  public function safeUp()
  {
    // what the player did, the JSON of ctf-audit tools/story.py, written by audit/import
    $this->addColumn('{{%audit_session}}', 'story', $this->db->getSchema()->createColumnSchemaBuilder('MEDIUMTEXT')->null()->after('features'));
  }

  public function safeDown()
  {
    $this->dropColumn('{{%audit_session}}', 'story');
  }
}
