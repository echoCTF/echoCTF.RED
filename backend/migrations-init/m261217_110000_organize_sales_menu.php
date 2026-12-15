<?php

use yii\db\Migration;

/**
 * Groups the entries of the "Sales" menu under named separators (the
 * `dropdown-header` rows that the other menus use).
 *
 * Sales Dashboard
 * Customers and payments: Customers, Subscriptions, Player Products, Payment History, Shared Payments
 * Catalog: Products, Prices, Product Networks
 * Stripe: Webhook, Subscription Events, Subscription Cancellations
 * Reports: Business Results, Group Report, Saved Queries
 * Promotions: Promo Campaigns
 *
 * The entries are found by their URL, an entry that is missing or that was
 * changed by hand stays as it is. Entries that are not listed here are kept after
 * the groups, in their order.
 */
class m261217_110000_organize_sales_menu extends Migration
{
  const PARENT_URL = '/sales/default/index';

  /** @var string[] the entries before the first separator */
  public $top = ['/sales/default/index'];

  /** @var array separator text => URLs of its entries, in order */
  public $groups = [
    'Customers and payments' => [
      '/sales/player-customer/index',
      '/sales/player-subscription/index',
      '/sales/player-product/index',
      '/sales/player-payment-history/index',
      '/sales/default/shared-payments',
    ],
    'Catalog' => [
      '/sales/product/index',
      '/sales/price/index',
      '/sales/product-network/index',
    ],
    'Stripe' => [
      '/sales/stripe-webhook/index',
      '/sales/subscription-event/index',
      '/sales/subscription-cancellation/index',
    ],
    'Reports' => [
      '/sales/default/business-results',
      '/sales/group-report/report',
      '/sales/saved-query/list',
    ],
    'Promotions' => [
      '/sales/promo-campaign/index',
    ],
  ];

  /** @var string[] the order before this migration, to go back */
  public $before = [
    '/sales/default/index',
    '/sales/player-customer/index',
    '/sales/player-subscription/index',
    '/sales/player-product/index',
    '/sales/product/index',
    '/sales/price/index',
    '/sales/product-network/index',
    '/sales/player-payment-history/index',
    '/sales/stripe-webhook/index',
    '/sales/default/shared-payments',
    '/sales/default/business-results',
    '/sales/subscription-event/index',
    '/sales/subscription-cancellation/index',
    '/sales/group-report/report',
    '/sales/saved-query/list',
    '/sales/promo-campaign/index',
  ];

  protected function header($text)
  {
    return '<div class="dropdown-header">' . $text . '</div>';
  }

  protected function parentId()
  {
    return $this->db->createCommand('SELECT id FROM mui_menu WHERE parent_id IS NULL AND url = :url', [':url' => self::PARENT_URL])->queryScalar();
  }

  /**
   * @return int|false the id of the entry with the url under the parent
   */
  protected function entry($parentId, $url)
  {
    return $this->db->createCommand('SELECT id FROM mui_menu WHERE parent_id = :p AND url = :url ORDER BY id LIMIT 1', [':p' => $parentId, ':url' => $url])->queryScalar();
  }

  protected function setOrder($id, $order)
  {
    $this->db->createCommand('UPDATE mui_menu SET sort_order = :o WHERE id = :id', [':o' => $order, ':id' => $id])->execute();
  }

  /**
   * Puts the entries not in $placed after the others, in their order
   */
  protected function placeRest($parentId, array $placed, $order)
  {
    $ids = $this->db->createCommand('SELECT id FROM mui_menu WHERE parent_id = :p ORDER BY sort_order, id', [':p' => $parentId])->queryColumn();
    foreach ($ids as $id) {
      if (!in_array($id, $placed)) {
        $this->setOrder($id, $order++);
      }
    }
  }

  public function safeUp()
  {
    $parentId = $this->parentId();
    if (!$parentId) {
      echo "    > Sales menu not found, skipping.\n";
      return true;
    }

    $order = 0;
    $placed = [];
    foreach ($this->top as $url) {
      if ($id = $this->entry($parentId, $url)) {
        $this->setOrder($id, $order++);
        $placed[] = $id;
      }
    }
    foreach ($this->groups as $text => $urls) {
      $ids = [];
      foreach ($urls as $url) {
        if ($id = $this->entry($parentId, $url)) {
          $ids[] = $id;
        }
      }
      if (!$ids) {
        continue;
      }
      $label = $this->header($text);
      $headerId = $this->db->createCommand('SELECT id FROM mui_menu WHERE parent_id = :p AND label = :l ORDER BY id LIMIT 1', [':p' => $parentId, ':l' => $label])->queryScalar();
      if (!$headerId) {
        $this->insert('mui_menu', ['label' => $label, 'visibility' => 'admin', 'parent_id' => $parentId, 'sort_order' => $order, 'enabled' => 1]);
        $headerId = $this->db->createCommand('SELECT id FROM mui_menu WHERE parent_id = :p AND label = :l ORDER BY id LIMIT 1', [':p' => $parentId, ':l' => $label])->queryScalar();
      }
      $this->setOrder($headerId, $order++);
      $placed[] = $headerId;
      foreach ($ids as $id) {
        $this->setOrder($id, $order++);
        $placed[] = $id;
      }
    }
    $this->placeRest($parentId, $placed, $order);
  }

  public function safeDown()
  {
    $parentId = $this->parentId();
    if (!$parentId) {
      return true;
    }
    foreach (array_keys($this->groups) as $text) {
      $this->delete('mui_menu', ['parent_id' => $parentId, 'label' => $this->header($text)]);
    }
    $order = 0;
    $placed = [];
    foreach ($this->before as $url) {
      if ($id = $this->entry($parentId, $url)) {
        $this->setOrder($id, $order++);
        $placed[] = $id;
      }
    }
    $this->placeRest($parentId, $placed, $order);
  }
}
