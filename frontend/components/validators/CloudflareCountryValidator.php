<?php

namespace app\components\validators;

use yii\validators\Validator;

/**
 * Picks the country from the Cloudflare `CF-IPCountry` request header and
 * writes it into $countryAttribute of the model. The value is only used when
 * it is a two letter code that exists in the country table.
 *
 * It never adds errors. When the header is missing or unknown the attribute is left untouched.
 *
 * Usage in a form (the attribute it is attached to is only the trigger):
 *
 *   ['username', '\app\components\validators\CloudflareCountryValidator'],
 */
class CloudflareCountryValidator extends Validator
{
  /**
   * @var string name of the request header set by Cloudflare
   */
  public $header = 'CF-IPCountry';

  /**
   * @var string model attribute that receives the country
   */
  public $countryAttribute = 'country';

  /**
   * {@inheritdoc}
   */
  public $skipOnEmpty = false;

  /**
   * {@inheritdoc}
   */
  public function validateAttribute($model, $attribute)
  {
    $country = static::findCountry(\Yii::$app->request->headers->get($this->header));
    if ($country !== null) {
      $model->{$this->countryAttribute} = $country;
    }
  }

  /**
   * @param string|null $value value of the header
   * @return string|null the country id, null when the value is empty, malformed or not in the country table
   */
  public static function findCountry($value)
  {
    $value = strtoupper(trim((string) $value));
    if (preg_match('/^[A-Z]{2}$/', $value) !== 1) {
      return null;
    }
    $exists = (new \yii\db\Query())->from('country')->where(['id' => $value])->exists();
    return $exists ? $value : null;
  }
}
