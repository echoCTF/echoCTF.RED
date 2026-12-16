<?php

namespace app\modules\sales\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "promo_campaign".
 *
 * One mailing or News item. The single use Stripe promotion code of each player
 * on its saved query is generated with `./backend/yii promo/generate <id>`.
 *
 * @property int $id
 * @property string $name Uppercase prefix of the codes, for example JUN-EMAIL-A
 * @property string $query_id Key of the saved query that lists the players
 * @property float $percent_off
 * @property string|null $product_ids Comma separated Stripe product ids, empty means all products
 * @property string|null $price_id Stripe price id, its amount is the minimum amount of the codes, empty means no minimum
 * @property string|null $expires_at
 * @property string|null $stripe_coupon_id
 * @property string|null $generate_queued_at Set while the codes wait for the cron sales/generate-pending-promo
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property int|null $codes_count Only set by findWithCounts()
 * @property int|null $redeemed_count Only set by findWithCounts()
 * @property int|null $passed_on_count Only set by findWithCounts()
 */
class PromoCampaign extends \yii\db\ActiveRecord
{
  /** @var string the group of the saved queries that list players to email */
  const QUERY_GROUP = 'Player email lists';

  public $codes_count;
  public $redeemed_count;
  public $passed_on_count;

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'promo_campaign';
  }

  /**
   * {@inheritdoc}
   */
  public function behaviors()
  {
    return [
      [
        'class' => TimestampBehavior::class,
        'createdAtAttribute' => 'created_at',
        'updatedAtAttribute' => 'updated_at',
        'value' => new Expression('NOW()'),
      ],
    ];
  }

  /**
   * @return array the saved queries, key => [group, title, description, sql]
   */
  public static function savedQueries()
  {
    return SavedQuery::all();
  }

  /**
   * @param string[] $include ids to keep in the list even when the product is not active (the ones already saved)
   * @return array Stripe product id => "name (id)" of the active products of the database, and the ones in $include
   */
  public static function productOptions(array $include = [])
  {
    $options = [];
    $products = Product::find()->select(['id', 'name'])->where(['active' => 1]);
    if ($include) {
      $products->orWhere(['id' => $include]);
    }
    foreach ($products->orderBy(['name' => SORT_ASC])->asArray()->all() as $product) {
      $options[$product['id']] = $product['name'] . ' (' . $product['id'] . ')';
    }

    return $options;
  }

  /**
   * @param string[] $include ids to keep in the list even when the price is not active (the one already saved)
   * @return array Stripe price id => "product name: amount / interval" of the active prices of the database, and the ones in $include
   */
  public static function priceOptions(array $include = [])
  {
    $prices = Price::find()->with('product')->where(['active' => 1]);
    if ($include) {
      $prices->orWhere(['id' => $include]);
    }
    $options = [];
    foreach ($prices->all() as $price) {
      $options[$price->id] = static::priceLabel($price);
    }
    asort($options);

    return $options;
  }

  /**
   * @param Price $price
   * @return string for example "echoCTF.RED Hunter: 40.00 EUR / 6 months"
   */
  public static function priceLabel(Price $price)
  {
    $every = $price->recurring_interval === 'one-off'
      ? Yii::t('app', 'one-off')
      : '/ ' . ($price->interval_count > 1 ? $price->interval_count . ' ' . $price->recurring_interval . 's' : $price->recurring_interval);

    return sprintf('%s: %s %s %s', $price->product ? $price->product->name : $price->product_id, number_format($price->unit_amount / 100, 2, '.', ''), strtoupper($price->currency), $every);
  }

  /**
   * The price has to exist and, when products are selected, to belong to one of them
   * @param string $attribute
   */
  public function validatePriceId($attribute)
  {
    if (!$this->price_id || (!$this->isNewRecord && !$this->isAttributeChanged('price_id'))) {
      return;
    }
    $price = $this->price;
    if ($price === null) {
      $this->addError($attribute, Yii::t('app', 'Choose a price from the list.'));
    } elseif ($this->productList && !in_array($price->product_id, $this->productList, true)) {
      $this->addError($attribute, Yii::t('app', 'The price belongs to a product that is not selected.'));
    }
  }

  /**
   * The products the coupon applies to, for the three ways to set a campaign:
   * nothing chosen is every product, products chosen are those products on any
   * price (1, 6 or 12 months), and a price chosen alone is the product of that
   * price, with the amount of the price as the minimum cost.
   * @return string[] Stripe product ids, empty means all products
   */
  public function getAppliesToProducts()
  {
    if ($this->productList) {
      return $this->productList;
    }

    return $this->price ? [$this->price->product_id] : [];
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getPrice()
  {
    return $this->hasOne(Price::class, ['id' => 'price_id']);
  }

  /**
   * @return string[] the Stripe product ids of the campaign, empty means all products
   */
  public function getProductList()
  {
    return $this->product_ids ? explode(',', $this->product_ids) : [];
  }

  /**
   * Sets product_ids from the list of the form. The products of a campaign
   * whose codes were generated cannot change.
   * @param string[]|string|null $ids
   */
  public function setProductList($ids)
  {
    if ($this->isLocked) {
      return;
    }
    $ids = array_values(array_filter(array_map('trim', (array) $ids), 'strlen'));
    $this->product_ids = $ids ? implode(',', $ids) : null;
  }

  /**
   * The products have to exist in the products of the database
   * @param string $attribute
   */
  public function validateProductList($attribute)
  {
    $ids = $this->productList;
    if (!$ids || (!$this->isNewRecord && !$this->isAttributeChanged('product_ids'))) {
      return;
    }
    if ((int) Product::find()->where(['id' => $ids])->count() !== count(array_unique($ids))) {
      $this->addError($attribute, Yii::t('app', 'Choose products from the list.'));
    }
  }

  /**
   * @return array key => "key: title" of the saved queries that list players to email
   */
  public static function queryOptions()
  {
    $options = [];
    foreach (static::savedQueries() as $id => $query) {
      if (($query['group'] ?? null) === static::QUERY_GROUP) {
        $options[$id] = $id . ': ' . $query['title'];
      }
    }
    return $options;
  }

  /**
   * @return \yii\db\ActiveQuery campaigns with the number of codes and of redeemed codes
   */
  public static function findWithCounts()
  {
    return static::find()->select([
      'promo_campaign.*',
      'codes_count' => '(SELECT COUNT(*) FROM promo_code c WHERE c.campaign_id = promo_campaign.id)',
      'redeemed_count' => '(SELECT COUNT(*) FROM promo_code c WHERE c.campaign_id = promo_campaign.id AND c.redeemed_at IS NOT NULL)',
      'passed_on_count' => '(SELECT COUNT(*) FROM promo_code c WHERE c.campaign_id = promo_campaign.id AND c.redeemed_player_id IS NOT NULL AND c.redeemed_player_id <> c.player_id)',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['name', 'query_id', 'percent_off'], 'required'],
      [['name', 'query_id', 'product_ids', 'price_id', 'expires_at'], 'trim'],
      [['product_ids'], 'filter', 'filter' => function ($value) {
        return preg_replace('/\s+/', '', (string) $value);
      }],
      [['expires_at', 'product_ids', 'price_id'], 'default', 'value' => null],
      [['price_id'], 'match', 'pattern' => '/^[A-Za-z0-9_]+$/', 'message' => Yii::t('app', 'Choose a price from the list.')],
      [['price_id'], 'validatePriceId'],
      [['productList'], 'safe'],
      [['productList'], 'validateProductList'],
      [['name'], 'match', 'pattern' => '/^[A-Z0-9][A-Z0-9-]{1,23}$/', 'message' => Yii::t('app', 'Use 2 to 24 uppercase letters, digits or dashes.')],
      [['name'], 'unique'],
      [['query_id'], 'in', 'range' => array_keys(static::queryOptions())],
      [['percent_off'], 'number', 'min' => 0.01, 'max' => 100],
      [['product_ids'], 'match', 'pattern' => '/^[A-Za-z0-9_]+(,[A-Za-z0-9_]+)*$/', 'message' => Yii::t('app', 'Use Stripe product ids separated by commas.')],
      [['expires_at'], 'date', 'format' => 'php:Y-m-d H:i:s', 'message' => Yii::t('app', 'Use the format 2027-06-30 23:59:59.')],
      [['name', 'percent_off', 'product_ids', 'price_id', 'expires_at'], 'validateNotLocked'],
    ];
  }

  /**
   * The coupon and the codes in Stripe cannot be changed, so the fields that
   * went into them are locked once the codes were generated.
   * @param string $attribute
   */
  public function validateNotLocked($attribute)
  {
    if (!$this->isNewRecord && $this->stripe_coupon_id && $this->isAttributeChanged($attribute)) {
      $this->addError($attribute, Yii::t('app', 'The codes were generated, this cannot change any more.'));
    }
  }

  /**
   * @return PromoCampaign[] the campaigns whose codes wait for the cron, oldest first
   */
  public static function findQueued()
  {
    return static::find()->where(['IS NOT', 'generate_queued_at', null])->orderBy(['id' => SORT_ASC])->all();
  }

  /**
   * @return bool true when the Stripe coupon was created, the codes cannot be edited then
   */
  public function getIsLocked()
  {
    return !$this->isNewRecord && !empty($this->stripe_coupon_id);
  }

  /**
   * @return \yii\db\ActiveQuery
   */
  public function getCodes()
  {
    return $this->hasMany(PromoCode::class, ['campaign_id' => 'id']);
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'name' => Yii::t('app', 'Name (code prefix)'),
      'query_id' => Yii::t('app', 'Players'),
      'percent_off' => Yii::t('app', 'Percent off'),
      'product_ids' => Yii::t('app', 'Stripe products'),
      'productList' => Yii::t('app', 'Stripe products'),
      'price_id' => Yii::t('app', 'Minimum price'),
      'expires_at' => Yii::t('app', 'Codes expire at'),
      'stripe_coupon_id' => Yii::t('app', 'Stripe coupon'),
      'generate_queued_at' => Yii::t('app', 'Queued for generation'),
      'codes_count' => Yii::t('app', 'Codes'),
      'redeemed_count' => Yii::t('app', 'Redeemed'),
      'passed_on_count' => Yii::t('app', 'Passed on'),
      'created_at' => Yii::t('app', 'Created'),
      'updated_at' => Yii::t('app', 'Updated'),
    ];
  }
}
