<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Expression;
use yii\db\Query;
use app\components\AuditBundle;
use app\modules\llm\models\AuditSessionJudgement;
use app\modules\llm\models\LlmProvider;
use app\modules\moderation\models\AuditMatch;
use app\modules\moderation\models\AuditPair;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditTargetIgnore;

/**
 * ctf-audit session bundles.
 *
 * The bundles are synced onto the moderator server by rsync. audit/import adds the
 * ones that have no audit_session row yet, analyzes them and converts them for the
 * replay in the moderator interface. The sessions of one player on one target are then
 * merged and analyzed as one (audit_pair). audit/compare looks at all of them together
 * (audit_match). audit/judge asks an LLM about the ones that a moderator queued.
 * Meant to run from cron.
 */
class AuditController extends Controller
{
  /** how many sessions audit/rescore scores at once */
  const RESCORE = 25;

  /** @var string only import this bundle */
  public $bundle = '';
  /** @var int redo the analysis and the conversion of bundles that are already imported */
  public $force = 0;
  /** @var int also import bundles that have no player or no target */
  public $incomplete = 0;
  /** @var int audit/archive: archive the bundles not changed for this many days */
  public $days = 10;

  public function options($actionID)
  {
    $options = parent::options($actionID);
    if ($actionID === 'import') {
      $options[] = 'bundle';
      $options[] = 'force';
      $options[] = 'incomplete';
    }
    if ($actionID === 'archive') {
      $options[] = 'days';
    }
    return $options;
  }

  /**
   * Move the bundles not changed for --days days (default 10) into the archive, .archive next to the bundles.
   * audit/import no longer looks at them, the moderator interface and the merges still read them there.
   * Keep --days above the days the docker servers keep a bundle, or rsync copies it back.
   */
  public function actionArchive()
  {
    $days = (int)$this->days;
    if ($days < 1) {
      $this->stderr("--days must be at least 1\n");
      return ExitCode::USAGE;
    }
    $root = AuditBundle::path();
    $archive = $root . '/' . AuditBundle::ARCHIVE_DIR;
    if (!is_dir($archive) && !mkdir($archive, 0755)) {
      $this->stderr("cannot create $archive\n");
      return ExitCode::CANTCREAT;
    }
    $before = time() - $days * 86400;
    $stats = ['archived' => 0, 'kept' => 0, 'failed' => 0];
    foreach (AuditBundle::bundles() as $name) {
      $dir = $root . '/' . $name;
      // the newest change of the folder or of a file in it
      $changed = (int)filemtime($dir);
      foreach (scandir($dir) as $f) {
        if ($f !== '.' && $f !== '..') {
          $changed = max($changed, (int)filemtime($dir . '/' . $f));
        }
      }
      if ($changed >= $before) {
        $stats['kept']++;
        continue;
      }
      if (file_exists($archive . '/' . $name) || !rename($dir, $archive . '/' . $name)) {
        $this->stderr("$name: cannot move it into " . AuditBundle::ARCHIVE_DIR . "\n");
        $stats['failed']++;
        continue;
      }
      $stats['archived']++;
    }
    $this->stdout(sprintf("archived=%d kept=%d failed=%d\n", $stats['archived'], $stats['kept'], $stats['failed']));
    return $stats['failed'] ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
  }

  /**
   * Gzip the cache files of the bundles already imported, without importing anything: each file of
   * .cache/<bundle> becomes <name>.gz. audit/import does the same for the bundles it imports.
   */
  public function actionGzipCache()
  {
    $bundles = $files = $failed = 0;
    $root = AuditBundle::path() . '/' . AuditBundle::CACHE_DIR;
    foreach (is_dir($root) ? scandir($root) : [] as $name) {
      if (!AuditBundle::validBundleName($name) || !is_dir($root . '/' . $name)) {
        continue;
      }
      $n = AuditBundle::gzipCache($name, $error);
      if ($n === false) {
        $this->stderr("$name: $error\n");
        $failed++;
        continue;
      }
      $bundles++;
      $files += $n;
    }
    $this->stdout("bundles=$bundles files=$files failed=$failed\n");
    return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
  }

  /**
   * Compare the imported sessions of all players that are not suspended or deleted and keep the matches in audit_match,
   * see AuditMatch::sync().
   */
  public function actionCompare()
  {
    $sessions = $ignore = [];
    $query = AuditSession::find()->select(['bundle', 'player_id', 'target_id'])
      ->where(['not', ['player_id' => null]])->andWhere(['not', ['target_id' => null]])->andWhere(['not', ['analyzed_at' => null]])
      ->andWhere(['<>', 'review_status', 'deleted'])->orderBy(['id' => SORT_ASC])->asArray();
    AuditSession::leaveOutSuspended($query);
    foreach ($query->all() as $s) {
      $targetId = (int)$s['target_id'];
      $ignore[$targetId] = $ignore[$targetId] ?? [AuditTargetIgnore::forTarget($targetId), AuditTargetIgnore::startMs($targetId)];
      $sessions[] = ['bundle' => $s['bundle'], 'player' => (int)$s['player_id'], 'target' => $targetId,
        'ignore' => $ignore[$targetId][0], 'start_ms' => (int)$ignore[$targetId][1]];
    }
    $matches = AuditBundle::compare($sessions, $error);
    if ($matches === null) {
      $this->stderr("compare failed: $error\n");
      return ExitCode::UNSPECIFIED_ERROR;
    }
    $trans = AuditMatch::getDb()->beginTransaction();
    try {
      $stats = AuditMatch::sync($matches);
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      throw $e;
    }
    $this->stdout(sprintf("sessions=%d matches=%d new=%d changed=%d reopened=%d removed=%d\n",
      count($sessions), count($matches), $stats['new'], $stats['changed'], $stats['reopened'], $stats['removed']));
    return ExitCode::OK;
  }

  /**
   * Calculate the scores, the evidence and the verdicts of the sessions and merged sessions already imported again with
   * the points of now, from what is stored. No bundle is read. A verdict that a moderator changed is replaced, as when
   * the session is analyzed again, the review status is kept.
   */
  public function actionRescore()
  {
    foreach (['sessions' => AuditSession::class, 'merged' => AuditPair::class] as $name => $class) {
      $stats = ['changed' => 0, 'old' => 0];
      $ids = $class::find()->select('id')->where(['not', ['analyzed_at' => null]])->andWhere(['not', ['features' => null]])->column();
      foreach (array_chunk($ids, self::RESCORE) as $chunk) {
        $rows = $class::find()->select(['id', 'score', 'verdict', 'evidence', 'features', 'analyzed_at'])->where(['id' => $chunk])->indexBy('id')->asArray()->all();
        $results = AuditBundle::rescore(array_column($rows, 'features', 'id'), $error);
        if ($results === null) {
          $this->stderr("rescore failed: $error\n");
          return ExitCode::UNSPECIFIED_ERROR;
        }
        foreach ($results as $id => $result) {
          if ($result === null) {
            $stats['old']++;
            continue;
          }
          $row = $rows[$id];
          $evidence = json_encode($result['evidence']);
          if ((int)$row['score'] === (int)$result['score'] && $row['verdict'] === $result['verdict'] && $row['evidence'] === $evidence) {
            continue;
          }
          $features = json_encode($result['features'] + json_decode($row['features'], true));
          $trans = $class::getDb()->beginTransaction();
          try {
            // not a row that an import analyzed again meanwhile
            $stats['changed'] += $class::updateAll(['score' => (int)$result['score'], 'verdict' => (string)$result['verdict'], 'evidence' => $evidence, 'features' => $features],
              ['id' => $id, 'analyzed_at' => $row['analyzed_at']]);
            if ($class === AuditPair::class && ($pair = AuditPair::findOne($id)) !== null) {
              $pair->saveEvidenceTypes();
            }
            $trans->commit();
          } catch (\Throwable $e) {
            $trans->rollBack();
            throw $e;
          }
        }
      }
      $this->stdout(sprintf("%s=%d changed=%d old=%d\n", $name, count($ids), $stats['changed'], $stats['old']));
    }
    return ExitCode::OK;
  }

  /**
   * Write the evidence types of the merged sessions already imported again, without importing anything.
   */
  public function actionEvidenceTypes()
  {
    $updated = 0;
    foreach (AuditPair::find()->select('id')->column() as $id) {
      $pair = AuditPair::findOne($id);
      if ($pair !== null) {
        $pair->saveEvidenceTypes();
        $updated++;
      }
    }
    $this->stdout("updated=$updated\n");
  }

  /**
   * Compare the merged sessions already imported with the writeups of their targets, without importing
   * anything again. The ones of suspended and deleted players are left out. See AuditPair::checkWriteups().
   */
  public function actionWriteups()
  {
    $checked = $matched = 0;
    foreach (AuditSession::leaveOutSuspended(AuditPair::find()->select('id')->where(['<>', 'review_status', 'deleted']))->column() as $id) {
      $pair = AuditPair::findOne($id);
      if ($pair === null) {
        continue;
      }
      $n = $pair->checkWriteups();
      $checked++;
      if ($n) {
        $matched++;
        $this->stdout("pair {$pair->player_id}/{$pair->target_id}: $n commands in a writeup\n");
      }
    }
    $this->stdout("checked=$checked matched=$matched\n");
    return ExitCode::OK;
  }

  /**
   * Ask the LLM providers to judge the sessions and merged sessions queued in the moderator interface, one after the other.
   * It waits for each answer as long as the timeout of the provider allows, and saves the answer or the error.
   * A session that is too long for one request is sent in parts, one request for each and one for the verdict.
   * What is queued for a disabled provider waits until the provider is enabled. Nothing is asked while the LLM module is off.
   */
  public function actionJudge()
  {
    $judged = $failed = 0;
    foreach (['session' => AuditSession::class, 'pair' => AuditPair::class] as $name => $class) {
      foreach ($class::find()->select('id')->where(['llm_provider_id' => array_keys(LlmProvider::options())])->orderBy(['id' => SORT_ASC])->column() as $id) {
        $model = $class::findOne($id);
        $provider = $model === null ? null : LlmProvider::find()->enabled()->andWhere(['id' => $model->llm_provider_id])->one();
        if ($provider === null) {
          continue;
        }
        try {
          $judgement = AuditSessionJudgement::judge($model, $provider);
        } catch (\Throwable $e) {
          $failed++;
          $this->stderr("$name $id: " . $e->getMessage() . "\n");
          $judgement = null;
        }
        // queued for another provider meanwhile, it stays queued
        $class::updateAll(['llm_provider_id' => null], ['id' => $id, 'llm_provider_id' => $provider->id]);
        if ($judgement === null) {
          continue;
        }
        if ($judgement->error === null) {
          $judged++;
          $this->stdout("$name $id: {$judgement->verdict} by {$provider->name}\n");
        } else {
          $failed++;
          $this->stderr("$name $id: {$judgement->error}\n");
        }
      }
    }
    $this->stdout("judged=$judged failed=$failed\n");
    return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
  }

  /**
   * Import, analyze and convert the bundles that have not been imported yet.
   * A bundle without meta.json is still being recorded and is left for the next run.
   * The archived bundles (audit/archive) are imported again only with --force or --bundle.
   * The bundles of suspended and deleted players are not imported.
   * A new session sends its pair back to review only as in AuditPair::reopens().
   */
  public function actionImport()
  {
    // lowest priority for this process and the analysis tools it starts (they inherit it), so a long import never starves the web
    proc_nice(19);
    if (AuditBundle::toolsPath() === '') {
      $this->stderr("audit_tools_path is not set, set it on the configure page\n");
      return ExitCode::CONFIG;
    }
    if ($this->bundle !== '' && !AuditBundle::validBundleName($this->bundle)) {
      $this->stderr("invalid bundle name\n");
      return ExitCode::USAGE;
    }

    $stats = ['imported' => 0, 'skipped' => 0, 'purged' => 0, 'suspended' => 0, 'incomplete' => 0, 'live' => 0, 'failed' => 0, 'merged' => 0];
    $names = AuditBundle::bundles();
    if ($this->force || $this->bundle !== '') {
      $names = array_values(array_unique(array_merge($names, AuditBundle::archivedBundles())));
    }
    // the sessions queued in the moderator interface, archived ones included
    $queued = array_fill_keys(AuditSession::find()->select('bundle')->where(['reanalyze' => 1])->column(), true);
    $names = array_values(array_unique(array_merge($names, array_map('strval', array_keys($queued)))));
    foreach ($names as $name) {
      if ($this->bundle !== '' && $name !== $this->bundle) {
        continue;
      }
      if (AuditSession::isPurged($name)) {
        $stats['purged']++;
        continue;
      }
      $session = AuditSession::findOne(['bundle' => $name]);
      $again = $session !== null && isset($queued[$name]);
      if ($session !== null && $session->analyzed_at !== null && !$this->force && !$again) {
        $stats['skipped']++;
        continue;
      }
      $dir = AuditBundle::bundleDir($name);
      $meta = AuditBundle::meta($dir);
      if ($meta === null) {
        if ($again) {
          $session->updateAttributes(['reanalyze' => 0]);
          $this->stderr("$name: no bundle files, not analyzed again\n");
          $stats['failed']++;
          continue;
        }
        $this->stdout("$name: no meta.json yet, still recording\n");
        $stats['live']++;
        continue;
      }

      $playerId = $this->existingId('player', $meta['player_id'] ?? null);
      $targetId = $this->existingId('target', $meta['target_id'] ?? null);
      // a queued session keeps its player and target, a moderator may have attached them
      if ($again) {
        $playerId = $session->player_id ?? $playerId;
        $targetId = $session->target_id ?? $targetId;
      }
      // the player of the session too, a moderator may have attached another one; a player that does not exist was removed
      if (($playerId === null && (string)($meta['player_id'] ?? '') !== '') || AuditSession::isSuspended($playerId) || ($session !== null && AuditSession::isSuspended($session->player_id))) {
        $stats['suspended']++;
        continue;
      }
      if (!$this->incomplete && !$again && ($playerId === null || $targetId === null)) {
        $this->stdout("$name: no player or no target, not imported (use --incomplete=1)\n");
        $stats['incomplete']++;
        continue;
      }

      // imported now: no row yet, or its analysis failed until now
      $new = $session === null || $session->analyzed_at === null;
      if ($session === null) {
        $session = new AuditSession(['bundle' => $name]);
      }
      // bundles written before the sensor recorded a version are version 1
      $session->bundle_version = isset($meta['bundle_version']) && ctype_digit((string)$meta['bundle_version']) ? (int)$meta['bundle_version'] : 1;
      $session->player_id = $playerId;
      $session->target_id = $targetId;
      if ($again) {
        $session->reanalyze = 0;
      }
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
      if (AuditBundle::gzipCache($name, $error) === false) {
        $this->stderr("$name: $error\n");
      }
      $session->casts = AuditBundle::castCount($name, false);
      $session->save(false);
      if ($result !== null) {
        if ($new && AuditPair::reopens($session->verdict, $result['features']['cmds']['n_cmds'] ?? null)) {
          AuditPair::unreview($playerId, $targetId);
        }
        $stats['imported']++;
        $this->stdout(sprintf("%s: score %d %s\n", $name, $session->score, $session->verdict));
      }
    }
    foreach (AuditPair::toMerge() as $pair) {
      $merged = $this->mergePair($pair['player_id'], $pair['target_id']);
      $merged === null ? $stats['failed']++ : ($merged && $stats['merged']++);
    }
    $this->stdout(sprintf("imported=%d skipped=%d purged=%d suspended=%d incomplete=%d live=%d failed=%d merged=%d\n", $stats['imported'], $stats['skipped'], $stats['purged'], $stats['suspended'], $stats['incomplete'], $stats['live'], $stats['failed'], $stats['merged']));
    return $stats['failed'] ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
  }

  /**
   * Merge the sessions of a player on a target and analyze them as one (ctf-audit --merge).
   * A pair with only deleted sessions keeps its row as deleted, a pair with no session has no row. On a failure the row stays stale for the next run.
   * @return bool|null true when the pair was merged, false when it has no session, null on a failure
   */
  private function mergePair($playerId, $targetId)
  {
    $pair = AuditPair::findOne(['player_id' => $playerId, 'target_id' => $targetId]);
    $sessions = AuditPair::sessionsOf($playerId, $targetId)->orderBy(['started_at' => SORT_ASC, 'id' => SORT_ASC])->all();
    if (!$sessions) {
      if ($pair !== null) {
        if (AuditSession::find()->where(['player_id' => $playerId, 'target_id' => $targetId, 'review_status' => 'deleted'])->exists()) {
          $pair->updateAttributes(['stale' => 0, 'review_status' => 'deleted']);
        } else {
          $pair->delete();
        }
      }
      return false;
    }
    // a deleted pair with a session again, one was restored
    if ($pair !== null && $pair->review_status === 'deleted') {
      $pair->updateAttributes(['review_status' => 'unreviewed']);
    }
    $bundles = array_map(function ($s) {
      return $s->bundle;
    }, $sessions);
    $name = "pair $playerId/$targetId";
    // a session changed while the merge runs marks the pair stale again, so it is cleared first
    $ids = array_map(function ($s) {
      return $s->id;
    }, $sessions);
    if ($pair !== null) {
      $pair->updateAttributes(['stale' => 0]);
    }
    $began = time();
    $this->stdout("$name: merging " . count($bundles) . " bundles: " . implode(' ', $bundles) . "\n");
    $ignore = AuditTargetIgnore::forTarget($targetId);
    $startMs = AuditTargetIgnore::startMs($targetId);
    $result = AuditBundle::analyzeMerged($bundles, $error, $ignore, $startMs);
    $story = $result === null ? null : AuditBundle::storyMerged($bundles, $error, $ignore, $startMs);
    $summary = $story === null ? null : AuditBundle::summarizeMerged($bundles, $this->flagCodes($targetId, $playerId), $error, $ignore, $startMs);
    if ($summary === null) {
      $this->stderr("$name: merge failed: $error\n");
      if ($pair !== null) {
        $pair->updateAttributes(['stale' => 1]);
      }
      return null;
    }
    if ($pair === null) {
      $pair = new AuditPair(['player_id' => $playerId, 'target_id' => $targetId]);
    }
    $starts = array_filter(array_column($sessions, 'started_at'));
    $ends = array_filter(array_column($sessions, 'ended_at'));
    $pair->sessions = count($sessions);
    $pair->merged_session_id = max($ids);
    $pair->started_at = $starts ? min($starts) : null;
    $pair->ended_at = $ends ? max($ends) : null;
    $pair->score = (int)$result['score'];
    $pair->verdict = (string)$result['verdict'];
    $pair->evidence = json_encode(array_values($result['evidence'] ?? []));
    $pair->features = json_encode($result['features'] ?? new \stdClass());
    $pair->story = $story;
    $pair->summary = $summary;
    $pair->commands = $result['features']['cmds']['n_cmds'] ?? null;
    $pair->analyzed_at = date('Y-m-d H:i:s');
    $pair->save(false);
    // sessions were added while the merge ran, merge again at the next run
    $now = AuditPair::sessionsOf($playerId, $targetId)->select('id')->column();
    if (array_diff($now, $ids)) {
      $pair->updateAttributes(['stale' => 1]);
    }
    $pair->saveEvidenceTypes();
    $pair->checkWriteups();
    $this->stdout(sprintf("%s: %d sessions, score %d %s (%ds)\n", $name, $pair->sessions, $pair->score, $pair->verdict, time() - $began));
    return true;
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
