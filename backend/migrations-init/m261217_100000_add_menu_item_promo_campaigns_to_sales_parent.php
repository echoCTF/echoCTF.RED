<?php

use yii\db\Migration;

/**
 * Adds the Promo Campaigns page under the "Sales" menu parent.
 *
 * The menu is data of the `init_data` migrations, it does not exist yet while
 * the schema migrations (`migrate`) run on a new installation, so the item is
 * added here and not in m261216_160000_create_promo_campaign_tables.
 */
class m261217_100000_add_menu_item_promo_campaigns_to_sales_parent extends Migration
{
  public $label = 'Promo Campaigns';
  public $url = '/sales/promo-campaign/index';

  public function safeUp()
  {
    $parentId = $this->db->createCommand('SELECT id FROM mui_menu WHERE parent_id IS NULL AND url = :url', [':url' => '/sales/default/index'])->queryScalar();
    if (!$parentId) {
      throw new \yii\base\Exception('Parent menu "Sales" not found, fix lookup.');
    }
    // an installation that ran the old version of the promo campaign migration has the item already
    if ($this->db->createCommand('SELECT COUNT(*) FROM mui_menu WHERE url = :url', [':url' => $this->url])->queryScalar() > 0) {
      return true;
    }

    $this->insert('mui_menu', [
      'label' => $this->label,
      'url' => $this->url,
      'visibility' => 'admin',
      'parent_id' => $parentId,
      'sort_order' => (int) $this->db->createCommand('SELECT COUNT(*) FROM mui_menu WHERE parent_id = :p', [':p' => $parentId])->queryScalar(),
      'enabled' => 1,
    ]);
  }

  public function safeDown()
  {
    $this->delete('mui_menu', ['url' => $this->url]);
  }
}
