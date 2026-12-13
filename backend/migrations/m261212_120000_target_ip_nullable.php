<?php

use yii\db\Migration;

/**
 * Makes the `ip` column of the `{{%target}}` table nullable so that targets
 * can exist without an IP address assigned. Uniqueness/indices on `ip` are
 * untouched (the column carries no index); when set, the IP keeps behaving
 * exactly as before.
 */
class m261212_120000_target_ip_nullable extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->db->createCommand("ALTER TABLE `target` MODIFY `ip` int(10) unsigned DEFAULT NULL COMMENT 'The IP of the target'")->execute();
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    echo "Cannot be undone";
  }
}
