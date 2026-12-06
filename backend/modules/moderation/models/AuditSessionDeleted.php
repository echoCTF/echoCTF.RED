<?php

namespace app\modules\moderation\models;

use app\components\AuditBundle;

/**
 * Bundles whose session was deleted from the database by a moderator.
 * `audit/import` does not import the bundles listed here.
 *
 * @property string $bundle
 * @property string $deleted_at
 */
class AuditSessionDeleted extends \yii\db\ActiveRecord
{
  public static function tableName()
  {
    return 'audit_session_deleted';
  }

  public function rules()
  {
    return [
      [['bundle'], 'required'],
      [['bundle'], 'string', 'max' => 255],
      [['bundle'], 'validateBundleName'],
      [['bundle'], 'unique', 'on' => 'create'],
      [['deleted_at'], 'default', 'value' => function () { return date('Y-m-d H:i:s'); }],
      [['deleted_at'], 'datetime', 'format' => 'php:Y-m-d H:i:s'],
    ];
  }

  public function scenarios()
  {
    $s = parent::scenarios();
    $s['create'] = ['bundle', 'deleted_at'];
    $s['update'] = ['deleted_at'];
    return $s;
  }

  public function validateBundleName($attribute)
  {
    if (!AuditBundle::validBundleName($this->$attribute)) {
      $this->addError($attribute, 'Not a valid bundle name.');
    }
  }
}
