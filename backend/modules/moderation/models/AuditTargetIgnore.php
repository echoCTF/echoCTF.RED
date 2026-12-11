<?php

namespace app\modules\moderation\models;

use app\components\AuditBundle;

/**
 * A command line the audit analysis of the sessions of a target leaves out.
 * With no target, the entry applies to every target.
 * With `regex` set, the command is a regular expression (Python `re`) searched in the command line.
 * With `tree` set, the execs linked to the matching exec by exact parent pid, or through the parents
 * chain of bundle_version 3, are left out too.
 *
 * @property int $id
 * @property int|null $target_id null for every target
 * @property string $command the command line, the argv joined by spaces
 * @property int $tree
 * @property int $regex
 * @property string|null $description what the entry is for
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
      [['command'], 'required'],
      [['target_id'], 'integer'],
      [['target_id'], 'exist', 'targetClass' => \app\modules\gameplay\models\Target::class, 'targetAttribute' => 'id'],
      [['command'], 'string', 'max' => 4096],
      [['tree', 'regex'], 'boolean'],
      [['description'], 'string', 'max' => 255],
      [['command'], 'validateRegex'],
      [['command'], 'unique', 'targetAttribute' => ['target_id', 'command'], 'message' => 'This target already ignores this command.'],
    ];
  }

  public function attributeLabels()
  {
    return [
      'target_id' => 'Target (empty for every target)',
      'command' => 'Command line',
      'tree' => 'Include tree',
      'regex' => 'Regular expression',
      'description' => 'Description',
    ];
  }

  /**
   * A regular expression must compile in the Python the analyzer runs in.
   * Not checked when python cannot be started.
   */
  public function validateRegex($attribute)
  {
    if (!$this->regex) {
      return;
    }
    $rc = AuditBundle::run([AuditBundle::python(), '-c', 'import re, sys; re.compile(sys.argv[1])', (string)$this->$attribute], $out, $err, 10);
    if ($rc === 1) {
      $this->addError($attribute, 'Not a valid regular expression: ' . trim(strrchr(trim($err), "\n") ?: $err));
    }
  }

  public function getTarget()
  {
    return $this->hasOne(\app\modules\gameplay\models\Target::class, ['id' => 'target_id']);
  }

  /**
   * @return int milliseconds from the first exec of a session of the target that the analysis leaves out
   */
  public static function startMs($targetId)
  {
    if ($targetId === null) {
      return 0;
    }
    return (int)(new \yii\db\Query())->select('audit_ignore_start_ms')->from('target')->where(['id' => (int)$targetId])->scalar(static::getDb());
  }

  /**
   * The commands of a session that run many times, the candidates for the ignore list.
   * @param array[] $rows rows of AuditBundle::execList(), the healthcheck rows are not counted
   * @param string[] $ignored exact command lines the target already ignores
   * @param int $min a command is listed when it ran more than this many times
   * @return int[] command line => number of runs, the most repeated first
   */
  public static function repeated($rows, $ignored, $min)
  {
    $count = [];
    foreach ($rows as $r) {
      if (($r['group'] ?? '') !== '' || (string)$r['cmd'] === '') {
        continue;
      }
      $count[$r['cmd']] = ($count[$r['cmd']] ?? 0) + 1;
    }
    $count = array_filter($count, function ($n, $cmd) use ($min, $ignored) {
      return $n > $min && !in_array((string)$cmd, $ignored, true);
    }, ARRAY_FILTER_USE_BOTH);
    uksort($count, function ($a, $b) use ($count) {
      return [$count[$b], (string)$a] <=> [$count[$a], (string)$b];
    });
    return $count;
  }

  /**
   * @return array[] the entries of a target and the entries of every target, as ['command' => string, 'tree' => bool, 'regex' => bool]
   */
  public static function forTarget($targetId)
  {
    $where = ['target_id' => null];
    if ($targetId !== null) {
      $where = ['or', $where, ['target_id' => (int)$targetId]];
    }
    $rows = static::find()->select(['command', 'tree', 'regex'])->where($where)->orderBy('id')->asArray()->all();
    return array_map(function ($r) {
      return ['command' => (string)$r['command'], 'tree' => (bool)$r['tree'], 'regex' => (bool)$r['regex']];
    }, $rows);
  }
}
