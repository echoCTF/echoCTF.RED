<?php

use yii\db\Migration;

/**
 * Adds `price_id` to `{{%promo_campaign}}`: the optional Stripe price of the
 * campaign. The amount of the price is the minimum amount of the promotion
 * codes, so a code cannot be used on a cheaper price (for example the monthly
 * price when the campaign promotes the 6 month price). Empty means no minimum.
 */
class m261218_120000_add_price_id_to_promo_campaign extends Migration
{
  /**
   * {@inheritdoc}
   */
  public function safeUp()
  {
    $this->addColumn('{{%promo_campaign}}', 'price_id', $this->string(255)->null()->after('product_ids'));
  }

  /**
   * {@inheritdoc}
   */
  public function safeDown()
  {
    $this->dropColumn('{{%promo_campaign}}', 'price_id');
  }
}
