<?php

use yii\db\Migration;

/**
 * Makes the `mac` column of the `{{%target}}` table properly nullable and
 * conditionally unique.
 */
class m261212_093000_target_mac_nullable_and_conditionally_unique extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->db->createCommand("ALTER TABLE `target` MODIFY `mac` varchar(30) DEFAULT NULL COMMENT 'The mac associated with this IP'")->execute();
    $this->dropIndex('mac', '{{%target}}');
    $this->createIndex('mac', '{{%target}}', 'mac');
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    // Restore the original column definition (nullable, same as before).
    $this->db->createCommand("ALTER TABLE `target` MODIFY `mac` varchar(30) DEFAULT NULL COMMENT 'The mac associated with this IP'")->execute();
    $this->dropIndex('mac', '{{%target}}');
    $this->createIndex('mac', '{{%target}}', 'mac', true);
  }
}
