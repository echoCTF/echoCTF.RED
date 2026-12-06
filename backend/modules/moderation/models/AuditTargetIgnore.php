<?php

namespace app\modules\moderation\models;

/**
 * A command line the audit analysis of the sessions of a target leaves out.
 * With `tree` set, the execs linked to the matching exec by exact parent pid are left out too.
 *
 * @property int $id
 * @property int $target_id
 * @property string $command the command line, the argv joined by spaces
 * @property int $tree
 *
 * @property \app\modules\gameplay\models\Target $target
 */
class AuditTargetIgnore extends \yii\db\ActiveRecord
{
  public static function tableName()
  {
    return 'audit_target_ignore';
  }

  public function rules()
  {
    return [
      [['target_id', 'command'], 'required'],
      [['target_id'], 'integer'],
      [['target_id'], 'exist', 'targetClass' => \app\modules\gameplay\models\Target::class, 'targetAttribute' => 'id'],
      [['command'], 'string', 'max' => 4096],
      [['tree'], 'boolean'],
      [['command'], 'unique', 'targetAttribute' => ['target_id', 'command'], 'message' => 'This target already ignores this command.'],
    ];
  }

  public function attributeLabels()
  {
    return [
      'target_id' => 'Target',
      'command' => 'Command line',
      'tree' => 'Include tree',
    ];
  }

  public function getTarget()
  {
    return $this->hasOne(\app\modules\gameplay\models\Target::class, ['id' => 'target_id']);
  }

  /**
   * @return array[] the entries of a target as ['command' => string, 'tree' => bool]
   */
  public static function forTarget($targetId)
  {
    if ($targetId === null) {
      return [];
    }
    $rows = static::find()->select(['command', 'tree'])->where(['target_id' => (int)$targetId])->orderBy('id')->asArray()->all();
    return array_map(function ($r) {
      return ['command' => (string)$r['command'], 'tree' => (bool)$r['tree']];
    }, $rows);
  }
}
