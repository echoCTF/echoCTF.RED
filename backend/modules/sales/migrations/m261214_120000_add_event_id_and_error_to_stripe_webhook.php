<?php

use yii\db\Migration;

/**
 * Remember the Stripe event id of each received webhook and the error of the
 * ones that failed, so that missed and failed events can be replayed.
 */
class m261214_120000_add_event_id_and_error_to_stripe_webhook extends Migration
{
  public function safeUp()
  {
    $this->addColumn('{{%stripe_webhook}}', 'event_id', $this->string(255)->null()->defaultValue(null));
    $this->addColumn('{{%stripe_webhook}}', 'error', $this->text()->null()->defaultValue(null));
    $this->createIndex('idx-stripe_webhook-event_id', '{{%stripe_webhook}}', 'event_id');
  }

  public function safeDown()
  {
    $this->dropIndex('idx-stripe_webhook-event_id', '{{%stripe_webhook}}');
    $this->dropColumn('{{%stripe_webhook}}', 'error');
    $this->dropColumn('{{%stripe_webhook}}', 'event_id');
  }
}
