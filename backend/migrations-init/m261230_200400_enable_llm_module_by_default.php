<?php

use yii\db\Migration;

class m261230_200400_enable_llm_module_by_default extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->upsert('sysconfig', ['id' => 'module_llm_enabled', 'val' => '1']);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->delete('sysconfig', ['id' => 'module_llm_enabled']);
  }
}
