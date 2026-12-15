<?php

use yii\db\Migration;

/**
 * Handles the creation of the tables `{{%promo_campaign}}` and `{{%promo_code}}`
 * and the Promo Campaigns item of the Sales menu.
 *
 * A campaign is one mailing or News item. `query_id` is the saved query (key of
 * backend/modules/sales/queries.php) that lists the players of the mailing,
 * `percent_off` the discount of its Stripe coupon, `product_ids` the optional
 * comma separated Stripe products that the coupon applies to (empty means all)
 * and `expires_at` the optional end of the codes. `stripe_coupon_id` is the
 * Stripe coupon, created the first time the codes are generated.
 * `generate_queued_at` is set when the codes of a large campaign are left to
 * the cron `sales/generate-pending-promo` and cleared when they were generated.
 *
 * A promo code is the single use Stripe promotion code of one player of a
 * campaign. `redeemed_at` and `redeemed_event` (the Stripe checkout session or
 * subscription) are set by the Stripe webhook when the player used the code,
 * together with `redeemed_player_id`, the player that paid with it. It differs
 * from `player_id` when the code was passed on to someone else.
 */
class m261216_160000_create_promo_campaign_tables extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->createTable('{{%promo_campaign}}', [
      'id' => $this->primaryKey(),
      'name' => $this->string(24)->notNull(),
      'query_id' => $this->string(16)->notNull(),
      'percent_off' => $this->decimal(5, 2)->notNull(),
      'product_ids' => $this->string(255)->null(),
      'expires_at' => $this->datetime()->null(),
      'stripe_coupon_id' => $this->string(255)->null(),
      'generate_queued_at' => $this->datetime()->null(),
      'created_at' => $this->datetime()->null(),
      'updated_at' => $this->datetime()->null(),
    ]);
    $this->createIndex('{{%idx-promo_campaign-name}}', '{{%promo_campaign}}', 'name', true);

    $this->createTable('{{%promo_code}}', [
      'id' => $this->primaryKey(),
      'campaign_id' => $this->integer()->notNull(),
      'player_id' => $this->integer()->unsigned()->notNull(),
      'code' => $this->string(64)->notNull(),
      'stripe_promotion_code_id' => $this->string(255)->notNull(),
      'redeemed_at' => $this->datetime()->null(),
      'redeemed_event' => $this->string(255)->null(),
      'redeemed_player_id' => $this->integer()->unsigned()->null(),
      'created_at' => $this->datetime()->null(),
    ]);
    $this->createIndex('{{%idx-promo_code-campaign_player}}', '{{%promo_code}}', ['campaign_id', 'player_id'], true);
    $this->createIndex('{{%idx-promo_code-code}}', '{{%promo_code}}', 'code', true);
    $this->addForeignKey('{{%fk-promo_code-campaign_id}}', '{{%promo_code}}', 'campaign_id', '{{%promo_campaign}}', 'id', 'CASCADE', 'CASCADE');
    $this->addForeignKey('{{%fk-promo_code-player_id}}', '{{%promo_code}}', 'player_id', '{{%player}}', 'id', 'CASCADE', 'CASCADE');
    $this->addForeignKey('{{%fk-promo_code-redeemed_player_id}}', '{{%promo_code}}', 'redeemed_player_id', '{{%player}}', 'id', 'SET NULL', 'CASCADE');

    $parentId = (new \yii\db\Query())
      ->select('id')
      ->from('mui_menu')
      ->where(['like', 'label', 'Sales'])
      ->andWhere(['parent_id' => null])
      ->scalar();
    if (!$parentId) {
      throw new \yii\base\Exception('Parent menu "Sales" not found, fix lookup.');
    }
    $this->insert('mui_menu', [
      'label' => 'Promo Campaigns',
      'url' => '/sales/promo-campaign/index',
      'visibility' => 'admin',
      'parent_id' => $parentId,
      'sort_order' => (new \yii\db\Query())->from('mui_menu')->where(['parent_id' => $parentId])->count(),
      'enabled' => 1,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->delete('mui_menu', ['url' => '/sales/promo-campaign/index']);
    $this->dropTable('{{%promo_code}}');
    $this->dropTable('{{%promo_campaign}}');
  }
}
