<?php

use yii\db\Migration;

/**
 * Handles the creation of table `llm_provider`.
 * One row is one model of one LLM provider.
 */
class m261230_200000_create_llm_provider_table extends Migration
{
  public function safeUp()
  {
    $this->execute("CREATE TABLE llm_provider (
      id INT(11) NOT NULL AUTO_INCREMENT,
      name VARCHAR(255) NOT NULL,
      type VARCHAR(32) NOT NULL,
      base_url VARCHAR(255) DEFAULT NULL,
      api_key VARCHAR(255) DEFAULT NULL,
      model VARCHAR(255) NOT NULL,
      context_tokens INT(10) UNSIGNED NOT NULL,
      max_output_tokens INT(10) UNSIGNED NOT NULL,
      timeout SMALLINT(5) UNSIGNED NOT NULL,
      enabled TINYINT(1) NOT NULL DEFAULT 1,
      PRIMARY KEY (id),
      UNIQUE KEY `idx-llm_provider-name` (name)
    )");
  }

  public function safeDown()
  {
    $this->execute("DROP TABLE llm_provider");
  }
}
