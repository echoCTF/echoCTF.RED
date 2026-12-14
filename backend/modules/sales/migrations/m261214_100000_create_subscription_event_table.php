<?php

use yii\db\Migration;

/**
 * Funnel events of the subscription page: page views, product (price)
 * impressions and checkout starts.
 */
class m261214_100000_create_subscription_event_table extends Migration
{
  public function safeUp()
  {
    $this->createTable('{{%subscription_event}}', [
      'id' => $this->primaryKey(),
      'player_id' => $this->integer()->unsigned()->notNull(),
      'type' => $this->string(32)->notNull(),
      'price_id' => $this->string(255)->null(),
      'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
    ]);
    $this->createIndex('idx-subscription_event-type-created_at', '{{%subscription_event}}', ['type', 'created_at']);
    $this->createIndex('idx-subscription_event-player_id', '{{%subscription_event}}', 'player_id');
    $this->createIndex('idx-subscription_event-price_id', '{{%subscription_event}}', 'price_id');
  }

  public function safeDown()
  {
    $this->dropTable('{{%subscription_event}}');
  }
}
