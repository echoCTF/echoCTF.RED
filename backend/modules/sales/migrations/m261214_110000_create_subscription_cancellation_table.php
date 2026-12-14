<?php

use yii\db\Migration;

/**
 * The reason, feedback and comment a player gave when canceling a subscription,
 * as sent by Stripe in the subscription cancellation_details.
 */
class m261214_110000_create_subscription_cancellation_table extends Migration
{
  public function safeUp()
  {
    $this->createTable('{{%subscription_cancellation}}', [
      'id' => $this->primaryKey(),
      'player_id' => $this->integer()->unsigned()->notNull(),
      'subscription_id' => $this->string(255)->notNull(),
      'reason' => $this->string(64)->null(),
      'feedback' => $this->string(64)->null(),
      'comment' => $this->text()->null(),
      'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
      'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
    ]);
    $this->createIndex('idx-subscription_cancellation-subscription_id', '{{%subscription_cancellation}}', 'subscription_id', true);
    $this->createIndex('idx-subscription_cancellation-player_id', '{{%subscription_cancellation}}', 'player_id');
    $this->createIndex('idx-subscription_cancellation-feedback', '{{%subscription_cancellation}}', 'feedback');
  }

  public function safeDown()
  {
    $this->dropTable('{{%subscription_cancellation}}');
  }
}
