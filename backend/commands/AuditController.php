<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Expression;
use yii\db\Query;
use app\components\AuditBundle;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditTargetIgnore;

/**
 * ctf-audit session bundles.
 *
 * The bundles are synced onto the moderator server by rsync. audit/import adds the
 * ones that have no audit_session row yet, analyzes them and converts them for the
 * replay in the moderator interface. Meant to run from cron.
 */
class AuditController extends Controller
{
  /** @var string only import this bundle */
  public $bundle = '';
  /** @var int redo the analysis and the conversion of bundles that are already imported */
  public $force = 0;
  /** @var int also import bundles that have no player or no target */
  public $incomplete = 0;

  public function options($actionID)
  {
    $options = parent::options($actionID);
    if ($actionID === 'import') {
      $options[] = 'bundle';
      $options[] = 'force';
      $options[] = 'incomplete';
    }
    return $options;
  }

  /**
   * Import, analyze and convert the bundles that have not been imported yet.
   * A bundle without meta.json is still being recorded and is left for the next run.
   */
  public function actionImport()
  {
    if (AuditBundle::toolsPath() === '') {
      $this->stderr("audit_tools_path is not set, set it on the configure page\n");
      return ExitCode::CONFIG;
    }
    if ($this->bundle !== '' && !AuditBundle::validBundleName($this->bundle)) {
      $this->stderr("invalid bundle name\n");
      return ExitCode::USAGE;
    }

    $stats = ['imported' => 0, 'skipped' => 0, 'purged' => 0, 'incomplete' => 0, 'live' => 0, 'failed' => 0];
    foreach (AuditBundle::bundles() as $name) {
      if ($this->bundle !== '' && $name !== $this->bundle) {
        continue;
      }
      if (AuditSession::isPurged($name)) {
        $stats['purged']++;
        continue;
      }
      $session = AuditSession::findOne(['bundle' => $name]);
      if ($session !== null && $session->analyzed_at !== null && !$this->force) {
        $stats['skipped']++;
        continue;
      }
      $dir = AuditBundle::path() . '/' . $name;
      $meta = AuditBundle::meta($dir);
      if ($meta === null) {
        $this->stdout("$name: no meta.json yet, still recording\n");
        $stats['live']++;
        continue;
      }

      $playerId = $this->existingId('player', $meta['player_id'] ?? null);
      $targetId = $this->existingId('target', $meta['target_id'] ?? null);
      if (!$this->incomplete && ($playerId === null || $targetId === null)) {
        $this->stdout("$name: no player or no target, not imported (use --incomplete=1)\n");
        $stats['incomplete']++;
        continue;
      }

      if ($session === null) {
        $session = new AuditSession(['bundle' => $name]);
      }
      // bundles written before the sensor recorded a version are version 1
      $session->bundle_version = isset($meta['bundle_version']) && ctype_digit((string)$meta['bundle_version']) ? (int)$meta['bundle_version'] : 1;
      $session->player_id = $playerId;
      $session->target_id = $targetId;
      list($from, $to) = AuditBundle::timeRange($dir);
      $session->started_at = $from === null ? null : date('Y-m-d H:i:s', (int)$from);
      $session->ended_at = $to === null ? null : date('Y-m-d H:i:s', (int)$to);

      $result = AuditBundle::analyze($name, $error, AuditTargetIgnore::forTarget($targetId), AuditTargetIgnore::startMs($targetId));
      if ($result === null) {
        $this->stderr("$name: analysis failed: $error\n");
        $stats['failed']++;
      } else {
        $session->score = (int)$result['score'];
        $session->verdict = (string)$result['verdict'];
        $session->evidence = json_encode(array_values($result['evidence'] ?? []));
        $session->features = json_encode($result['features'] ?? new \stdClass());
        $session->analyzed_at = date('Y-m-d H:i:s');
      }

      $story = AuditBundle::story($name, $error, AuditTargetIgnore::forTarget($targetId), AuditTargetIgnore::startMs($targetId));
      if ($story === null) {
        $this->stderr("$name: story failed: $error\n");
      } else {
        $session->story = $story;
      }
      $session->save(false);

      if (!AuditBundle::convert($name, $output)) {
        $this->stderr("$name: conversion failed: " . strtok($output, "\n") . "\n");
      }
      if (!AuditBundle::summarize($name, $this->flagCodes($targetId, $playerId), $output, AuditTargetIgnore::forTarget($targetId), AuditTargetIgnore::startMs($targetId))) {
        $this->stderr("$name: summary failed: " . strtok($output, "\n") . "\n");
      }
      $session->casts = AuditBundle::castCount($name, false);
      $session->save(false);
      if ($result !== null) {
        $stats['imported']++;
        $this->stdout(sprintf("%s: score %d %s\n", $name, $session->score, $session->verdict));
      }
    }
    $this->stdout(sprintf("imported=%d skipped=%d purged=%d incomplete=%d live=%d failed=%d\n", $stats['imported'], $stats['skipped'], $stats['purged'], $stats['incomplete'], $stats['live'], $stats['failed']));
    return $stats['failed'] ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
  }

  /**
   * The flag codes of the target, and the encrypted ones of the player (the codes of the
   * private instances, as in TargetInstance::getEncryptedTreasures()).
   * @return string[]
   */
  private function flagCodes($targetId, $playerId)
  {
    if ($targetId === null) {
      return [];
    }
    $q = (new Query())->from('treasure')->select(['code'])->where(['target_id' => $targetId]);
    if ($playerId !== null) {
      $q->addSelect([new Expression(
        'MD5(HEX(AES_ENCRYPT(CONCAT(code, :playerId), :secretKey))) AS encrypted_code',
        [':playerId' => $playerId, ':secretKey' => Yii::$app->sys->treasure_secret_key]
      )]);
    }
    $codes = [];
    foreach ($q->all() as $row) {
      foreach (['code', 'encrypted_code'] as $k) {
        if (isset($row[$k]) && (string)$row[$k] !== '') {
          $codes[] = (string)$row[$k];
        }
      }
    }
    return array_values(array_unique($codes));
  }

  /**
   * @return int|null the id when it is numeric and the row exists in the table
   */
  private function existingId($table, $value)
  {
    if ($value === null || !ctype_digit((string)$value)) {
      return null;
    }
    return (new Query())->from($table)->where(['id' => (int)$value])->exists() ? (int)$value : null;
  }
}
