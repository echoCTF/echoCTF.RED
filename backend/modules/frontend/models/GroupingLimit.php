<?php

namespace app\modules\frontend\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * This is the model class for table "grouping_limit".
 *
 * Caps the players that the grouping filters assign to a grouping on signup.
 * When the limit is reached, new signups matching a filter of that grouping get
 * grouping 0, or when `strict` is set the signup is refused. Players already in
 * the grouping stay. After `ends_at` the grouping takes no new players.
 *
 * When a product is selected and `max_players` or `ends_at` are empty they are
 * filled from the product metadata keys `players` (number of
 * players) and `days` (days from today).
 *
 * @property int $id
 * @property int $grouping
 * @property string|null $product_id
 * @property int $max_players
 * @property string|null $ends_at
 * @property int $strict 1 refuses the signup when the grouping is closed, 0 sends the player to grouping 0
 * @property string|null $message text shown to the player when the grouping is closed, replaces the default message
 * @property int $notify_email 1 sends the notices by email, 0 does not
 * @property int $notify_discord 1 sends the notices to Discord, 0 does not
 * @property string|null $discord_webhook Discord webhook url of the limit, also receives the Discord notice
 * @property string|null $warning_template name of the email template of the 90% notice, null for the default
 * @property string|null $full_template name of the email template of the full notice, null for the default
 * @property string|null $admin_email address of the group administrator, also receives the limit notices
 * @property string|null $notified_warning_at when the admin was told the grouping reached 90% of the limit, null when not yet
 * @property string|null $notified_full_at when the admin was told the grouping is full, null when not yet
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class GroupingLimit extends \yii\db\ActiveRecord
{
  /** @var string email template of the 90% notice when the limit has none, GroupingLimitNotifier::TEMPLATE_WARNING */
  const DEFAULT_WARNING_TEMPLATE = 'groupLimitWarning';

  /** @var string email template of the full notice when the limit has none, GroupingLimitNotifier::TEMPLATE_FULL */
  const DEFAULT_FULL_TEMPLATE = 'groupLimitFull';

  /**
   * @var bool|int|null form only. When set, `ends_at` is filled from the `days`
   * metadata of the product. When not set `ends_at` is kept as typed, empty
   * means the limit never ends.
   */
  public $ends_from_product;

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'grouping_limit';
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
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['product_id', 'ends_at', 'message', 'admin_email'], 'default', 'value' => null],
      [['admin_email'], 'trim'],
      [['admin_email'], 'email'],
      [['admin_email'], 'string', 'max' => 255],
      [['discord_webhook'], 'default', 'value' => null],
      [['discord_webhook'], 'trim'],
      [['discord_webhook'], 'url', 'validSchemes' => ['https']],
      [['discord_webhook'], 'string', 'max' => 255],
      [['notify_email', 'notify_discord'], 'boolean'],
      [['notify_email', 'notify_discord'], 'default', 'value' => 1],
      [['warning_template', 'full_template'], 'default', 'value' => null],
      [['warning_template', 'full_template'], 'in', 'range' => array_keys(static::templateNames())],
      [['message'], 'string', 'max' => 1000],
      [['grouping'], 'required'],
      [['grouping'], 'integer', 'min' => 0, 'max' => 32767],
      [['grouping'], 'unique'],
      [['product_id'], 'string', 'max' => 40],
      [['max_players'], 'integer', 'min' => 0],
      // no client side check: an empty value is filled from the product by beforeValidate() on the server
      [['max_players'], 'required', 'enableClientValidation' => false, 'message' => Yii::t('app', '{attribute} cannot be blank. Type it or choose a product that has the players metadata.')],
      [['ends_at'], 'date', 'format' => 'php:Y-m-d H:i:s'],
      [['strict', 'ends_from_product'], 'boolean'],
      [['strict'], 'default', 'value' => 0],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function beforeValidate()
  {
    if ($this->product_id !== null && $this->product_id !== '') {
      $metadata = static::productMetadata($this->product_id);
      if (($this->max_players === null || $this->max_players === '') && isset($metadata->players)) {
        $this->max_players = (int) $metadata->players;
      }
      if ($this->ends_from_product && isset($metadata->days)) {
        $this->ends_at = date('Y-m-d H:i:s', strtotime('+' . (int) $metadata->days . ' days'));
      }
    }
    return parent::beforeValidate();
  }

  /**
   * The texts the signup shows when the limit has no message, the same as in
   * GroupingFilterValidator::validateAttribute() and SiteController::actionRegister().
   *
   * @param bool $strict
   * @return string
   */
  public static function defaultMessage($strict)
  {
    if ($strict) {
      return Yii::t('app', 'Registration is closed for your group, there are no seats left. Please contact your group administrator.');
    }
    return Yii::t('app', 'The seats of your group are full, so you joined the public platform instead. Please contact your group administrator.');
  }

  /**
   * {@inheritdoc}
   * A new limit means the admin has to be told again, so the sent notices are
   * cleared when the player limit changes.
   */
  public function beforeSave($insert)
  {
    if (!$insert && $this->isAttributeChanged('max_players')) {
      $this->notified_warning_at = null;
      $this->notified_full_at = null;
    }
    return parent::beforeSave($insert);
  }

  /**
   * @return array the email templates (Content, Email Templates), name => name
   */
  public static function templateNames()
  {
    $names = (new \yii\db\Query())->select('name')->from('email_template')->orderBy('name')->column();
    return array_combine($names, $names);
  }

  /**
   * @param string $productId
   * @return \stdClass|null decoded metadata of the product
   */
  public static function productMetadata($productId)
  {
    $metadata = (new \yii\db\Query())->select('metadata')->from('product')->where(['id' => $productId])->scalar();
    $decoded = $metadata ? json_decode($metadata) : null;
    return is_object($decoded) ? $decoded : null;
  }

  /**
   * @return array products that have the `players` metadata, id => name
   */
  public static function licenseProducts()
  {
    $products = [];
    $rows = (new \yii\db\Query())->select(['id', 'name', 'metadata'])->from('product')->all();
    foreach ($rows as $row) {
      $metadata = $row['metadata'] ? json_decode($row['metadata']) : null;
      if (is_object($metadata) && isset($metadata->players)) {
        $products[$row['id']] = $row['name'];
      }
    }
    return $products;
  }

  /**
   * @return array products that have the `days` metadata, id => name
   */
  public static function daysProducts()
  {
    $products = [];
    $rows = (new \yii\db\Query())->select(['id', 'name', 'metadata'])->from('product')->all();
    foreach ($rows as $row) {
      $metadata = $row['metadata'] ? json_decode($row['metadata']) : null;
      if (is_object($metadata) && isset($metadata->days)) {
        $products[$row['id']] = $row['name'];
      }
    }
    return $products;
  }

  /**
   * @param int $grouping
   * @return string|null a warning when the grouping has a limit that its
   *                     players exceed, null otherwise or when the limit has ended
   */
  public static function warningFor($grouping)
  {
    $limit = static::findOne(['grouping' => (int) $grouping]);
    if ($limit === null) {
      return null;
    }
    if ($limit->ends_at !== null && strtotime($limit->ends_at) < time()) {
      return null;
    }
    $players = $limit->getPlayerCount();
    if ($players > (int) $limit->max_players) {
      return Yii::t('app', 'Grouping {g} has {n} players, over its limit of {m}.', ['g' => (int) $grouping, 'n' => $players, 'm' => (int) $limit->max_players]);
    }
    return null;
  }

  /**
   * @return int the players in the grouping, active and not yet verified
   */
  public function getPlayerCount()
  {
    return (int) (new \yii\db\Query())->from('player')->where(['academic' => $this->grouping, 'status' => [8, 9, 10]])->count();
  }

  /**
   * @return string the players of the grouping per status, the statuses that
   *                count towards the limit first, e.g. "Counted: Active 359. Not counted: Suspended 102, Deleted 6"
   */
  public function getStatusSummary()
  {
    $rows = (new \yii\db\Query())->select(['status', 'n' => 'COUNT(*)'])->from('player')
      ->where(['academic' => $this->grouping])->groupBy('status')->orderBy(['status' => SORT_DESC])->all();
    $counted = [];
    $notCounted = [];
    foreach ($rows as $row) {
      $label = PlayerAR::STATUSES[(int) $row['status']] ?? (string) $row['status'];
      if (in_array((int) $row['status'], [8, 9, 10], true)) {
        $counted[] = $label . ' ' . $row['n'];
      } else {
        $notCounted[] = $label . ' ' . $row['n'];
      }
    }
    return Yii::t('app', 'Counted: {c}. Not counted: {n}', [
      'c' => $counted ? implode(', ', $counted) : '-',
      'n' => $notCounted ? implode(', ', $notCounted) : '-',
    ]);
  }

  /**
   * @return bool whether new players can no longer be assigned to the grouping,
   *              because it is full or the limit has ended
   */
  public function getIsClosed()
  {
    if ($this->ends_at !== null && strtotime($this->ends_at) < time()) {
      return true;
    }
    return $this->getPlayerCount() >= (int) $this->max_players;
  }

  /**
   * {@inheritdoc}
   */
  public function attributeLabels()
  {
    return [
      'id' => Yii::t('app', 'ID'),
      'grouping' => Yii::t('app', 'Grouping'),
      'product_id' => Yii::t('app', 'Product'),
      'max_players' => Yii::t('app', 'Max players'),
      'ends_at' => Yii::t('app', 'Ends at'),
      'strict' => Yii::t('app', 'Strict'),
      'message' => Yii::t('app', 'Message for the player'),
      'admin_email' => Yii::t('app', 'Group administrator email'),
      'notify_email' => Yii::t('app', 'Email notices'),
      'notify_discord' => Yii::t('app', 'Discord notices'),
      'discord_webhook' => Yii::t('app', 'Discord webhook'),
      'warning_template' => Yii::t('app', '90% notice template'),
      'full_template' => Yii::t('app', 'Full notice template'),
      'ends_from_product' => Yii::t('app', 'Fill Ends at from the product'),
      'notified_warning_at' => Yii::t('app', '90% notice sent'),
      'notified_full_at' => Yii::t('app', 'Full notice sent'),
      'created_at' => Yii::t('app', 'Created at'),
      'updated_at' => Yii::t('app', 'Updated at'),
    ];
  }
}
