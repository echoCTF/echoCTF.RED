<?php

namespace app\modules\moderation\controllers;

use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\web\NotFoundHttpException;
use app\components\AuditBundle;
use app\components\AuditEvidenceRows;
use app\modules\activity\models\Headshot;
use app\modules\activity\models\PlayerTargetHelp;
use app\modules\activity\models\PlayerTargetTraffic;
use app\modules\activity\models\Writeup;
use app\modules\activity\models\PlayerTreasure;
use app\modules\frontend\models\Player;
use app\modules\gameplay\models\Target;
use app\modules\gameplay\models\Treasure;
use app\modules\moderation\models\Abuser;
use app\modules\moderation\models\AuditCommandSearch;
use app\modules\moderation\models\AuditPair;
use app\modules\moderation\models\AuditPairSearch;
use app\modules\moderation\models\AuditRowSearch;
use app\modules\moderation\models\AuditSession;
use app\modules\moderation\models\AuditSessionSearch;
use app\modules\moderation\models\AuditTargetIgnore;
use app\modules\moderation\models\AuditTimelineSearch;

/**
 * Review of the ctf-audit session bundles imported by `backend audit/import`.
 * The web interface only reads the bundle files, it never runs the audit tools.
 */
class AuditController extends \app\components\BaseController
{
  public function behaviors()
  {
    return ArrayHelper::merge(parent::behaviors(), [
      'access' => [
        'rules' => [
          // any logged in user can look at a session, added to index and view of BaseController, the rest is admin only
          'authActions' => ['actions' => ['evidence', 'features', 'story', 'summary', 'output', 'commands', 'timeline', 'traffic', 'replay', 'artifact', 'bundle']],
        ],
      ],
      'verbs' => [
        'actions' => [
          'output' => ['POST'],
          'review' => ['POST'],
          'set-deleted' => ['POST'],
          'delete' => ['POST'],
          'bulk' => ['POST'],
          'bulk-pairs' => ['POST'],
          'delete-pair' => ['POST'],
          'attach' => ['POST'],
          'attach-pair' => ['POST'],
          'attach-target' => ['POST'],
          'attach-player' => ['POST'],
          'verdict' => ['POST'],
          'ignore-add' => ['POST'],
          'ignore-add-children' => ['POST'],
          'ignore-remove' => ['POST'],
          'repeated-add' => ['POST'],
        ],
      ],
    ]);
  }

  protected function findModel($id)
  {
    if (($model = AuditSession::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested session does not exist.');
    }
    return $model;
  }

  public function actionIndex()
  {
    $searchModel = new AuditSessionSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  /**
   * The player and target pairs (AuditPair).
   */
  public function actionPairs()
  {
    // the list starts the queue again, the skipped entries come back
    Yii::$app->session->remove('audit-review-skipped');
    $searchModel = new AuditPairSearch();
    $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
    return $this->render('pairs', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
  }

  public function actionView($id)
  {
    $model = $this->findModel($id);
    return $this->render('view', $this->playerTarget($model) + [
      'model' => $model,
      'pair' => $model->player_id === null || $model->target_id === null ? null
        : AuditPair::findOne(['player_id' => $model->player_id, 'target_id' => $model->target_id]),
    ]);
  }

  /**
   * @param AuditSession|AuditPair $model
   * @return array what the header of the view of a session or a pair shows about its player and target
   */
  private function playerTarget($model)
  {
    $pair = $model->player_id === null || $model->target_id === null ? null
      : ['player_id' => $model->player_id, 'target_id' => $model->target_id];
    return [
      'headshot' => $pair === null ? null : Headshot::findOne($pair),
      'writeups' => $model->target_id === null ? 0 : (int)Writeup::find()->where(['target_id' => $model->target_id])->count(),
      'activated' => $pair === null ? null : PlayerTargetHelp::findOne($pair),
    ];
  }

  /**
   * The sessions of one player on one target, merged and analyzed as one by `audit/import` (AuditPair).
   * With review=1 it is an entry of the review queue, a decision opens the next one. With abuser=1, after the
   * Agent decision, the filled in abuser entry is on top.
   */
  public function actionPair($id, $review = 0, $abuser = 0)
  {
    if (($model = AuditPair::findOne((int)$id)) === null) {
      // the last session of the pair was deleted from its grid
      return $this->redirect(['audit-review/next']);
    }
    // the bundles of the pair in the grid of the index, oldest first
    $provider = (new AuditSessionSearch(['with_deleted' => true, 'with_suspended' => true]))->search(['AuditSessionSearch' => ['player_id' => $model->player_id, 'target_id' => $model->target_id, 'review_status' => '']]);
    $provider->sort->defaultOrder = ['started_at' => SORT_ASC];
    return $this->render('pair', $this->playerTarget($model) + [
      'model' => $model,
      'sessionProvider' => $provider,
      'review' => (bool)$review,
      'abuser' => (bool)$abuser,
      'waiting' => AuditPairSearch::waiting(),
    ]);
  }

  /**
   * A tab of the view of a pair: features, story, summary or traffic.
   */
  public function actionPairTab($id, $tab, $review = 0)
  {
    $model = $this->findPair($id);
    switch ($tab) {
      case 'features':
        return $this->tab('_features_tab', ['model' => $model]);
      case 'story':
        return $this->storyTab($model);
      case 'summary':
        return $this->summaryTab($model->summaryData, $model);
      case 'traffic':
        return $this->tab('_traffic_tab', ['model' => $model, 'traffic' => PlayerTargetTraffic::findOne(['player_id' => $model->player_id, 'target_id' => $model->target_id])]);
      case 'commands':
        return $this->pairCommands($model);
      case 'timeline':
        return $this->pairTimeline($model);
      case 'replay':
        $groups = [];
        foreach ($model->mergedSessions as $s) {
          $groups[] = ['session' => $s] + $this->replayParts($s);
        }
        return $this->tab('_pair_replay_tab', ['groups' => $groups]);
      case 'abuser':
        return Json::encode(trim($this->renderAjax('_abuser_tab', ['model' => $model, 'review' => (bool)$review])));
    }
    throw new NotFoundHttpException('No such tab.');
  }

  /**
   * The Commands tab of a pair: the commands of its bundles, one after the other.
   */
  private function pairCommands(AuditPair $model)
  {
    $sessions = $model->mergedSessions;
    $commands = $this->commandRows($model);
    // the bundles that have commands, for the filter of the Bundle column
    $bundleFilter = [];
    foreach (array_unique(array_column($commands, 'bundle')) as $b) {
      $bundleFilter[$b] = substr($b, 0, 8);
    }
    return $this->commandList($model, $commands, [
      'model' => $sessions[0] ?? null,
      'merged' => true,
      'notice' => Yii::$app->session->getFlash('audit-commands-notice'),
      'tab' => $this->tabState('pair-tab', $model->id, ['tab' => 'commands']),
      'bundleFilter' => $bundleFilter,
    ]);
  }

  /**
   * The Timeline tab of a pair: the events of its bundles, one after the other.
   */
  private function pairTimeline(AuditPair $model)
  {
    $rows = null;
    foreach ($model->mergedSessions as $s) {
      $list = AuditBundle::timelineList(AuditBundle::chrootCacheDir($s->bundle) . '/timeline.jsonl');
      foreach ($list ?? [] as $r) {
        $r['bundle'] = $s->bundle;
        $rows[] = $r;
      }
    }
    if ($rows !== null) {
      foreach ($rows as $i => $r) {
        $rows[$i]['n'] = $i + 1;
      }
    }
    // the bundles that have timeline events, for the filter of the Bundle column
    $bundleFilter = [];
    foreach (array_unique(array_column($rows ?? [], 'bundle')) as $b) {
      $bundleFilter[$b] = substr($b, 0, 8);
    }
    $timelineSearch = new AuditTimelineSearch();
    return $this->tab('_timeline_tab', [
      'merged' => true,
      'bundleFilter' => $bundleFilter,
      'timeline' => null,
      'timelineRows' => $rows,
      'evidenceRows' => new AuditEvidenceRows($model),
      'timelineSearch' => $timelineSearch,
      'timelineProvider' => $rows === null ? null : $timelineSearch->search($rows, Yii::$app->request->queryParams),
    ]);
  }

  protected function findPair($id)
  {
    if (($model = AuditPair::findOne((int)$id)) === null) {
      throw new NotFoundHttpException('The requested pair does not exist.');
    }
    return $model;
  }

  /**
   * The Evidence tab of the view. It is also rendered with the page, as the tab the page opens on.
   */
  public function actionEvidence($id)
  {
    return $this->tab('_evidence_tab', ['model' => $this->findModel($id)]);
  }

  /**
   * The Traffic tab of the view.
   */
  public function actionTraffic($id)
  {
    $model = $this->findModel($id);
    return $this->tab('_traffic_tab', [
      'model' => $model,
      'traffic' => ($model->player_id === null || $model->target_id === null) ? null
        : PlayerTargetTraffic::findOne(['player_id' => $model->player_id, 'target_id' => $model->target_id]),
    ]);
  }

  /**
   * The Replay tab of the view.
   */
  public function actionReplay($id)
  {
    $model = $this->findModel($id);
    return $this->tab('_replay_tab', ['model' => $model] + $this->replayParts($model));
  }

  /**
   * @return array the captures of a session the Replay tab lists: casts, others and hidden
   */
  private function replayParts($model)
  {
    $cache = AuditBundle::chrootCacheDir($model->bundle);
    $casts = [];
    $others = [];
    $hidden = [];
    if (is_dir($cache)) {
      // the names without .gz, the files are gzipped by the import
      foreach (AuditBundle::cacheNames($cache) as $n) {
        if (!AuditBundle::validArtifactName($n)) {
          continue;
        }
        if (substr($n, -5) === '.cast') {
          // only pts and network streams get a player, the rest of the kinds
          // (pipe, misc) are just counted, they are noise in a listing
          if (AuditBundle::playableArtifact($n)) {
            $casts[] = $n;
          } else {
            $kind = AuditBundle::artifactKind($n);
            $hidden[$kind] = ($hidden[$kind] ?? 0) + 1;
          }
        } elseif ($n !== 'timeline.txt' && AuditBundle::artifactKind($n) === 'pts') {
          $others[] = $n;
        }
      }
    }
    // with a summary, only the streams of the processes it lists are offered for replay
    $summary = AuditBundle::summaryData($model->bundle);
    if ($summary !== null && isset($summary['replay_streams']) && is_array($summary['replay_streams'])) {
      $keep = array_flip($summary['replay_streams']);
      foreach ($casts as $i => $n) {
        if (!isset($keep[substr($n, 0, -5)])) {
          unset($casts[$i]);
          $hidden['healthcheck, docker exec or runc'] = ($hidden['healthcheck, docker exec or runc'] ?? 0) + 1;
        }
      }
      $casts = array_values($casts);
    }
    return ['casts' => $casts, 'others' => $others, 'hidden' => $hidden];
  }

  /**
   * The Commands tab of the view.
   */
  public function actionCommands($id)
  {
    $model = $this->findModel($id);
    return $this->commandList($model, $this->commandRows($model), [
      'model' => $model,
      'notice' => Yii::$app->session->getFlash('audit-commands-notice'),
      'tab' => $this->tabState('commands', $model->id),
    ]);
  }

  /**
   * @param AuditSession|AuditPair $model
   * @return array[] the rows of AuditBundle::execList(), of a pair one bundle after the other, each with the key n
   *   set to its position: it stays the same when the grid is sorted or filtered
   */
  private function commandRows($model)
  {
    $commands = [];
    $scripts = $model->featureData['exec']['script_rows'] ?? [];
    if ($model instanceof AuditPair) {
      foreach ($model->mergedSessions as $s) {
        foreach (AuditBundle::execList(AuditBundle::bundleDir($s->bundle, true), $scripts[$s->bundle] ?? []) as $c) {
          $c['bundle'] = $s->bundle;
          $commands[] = $c;
        }
      }
    } else {
      $commands = AuditBundle::execList(AuditBundle::bundleDir($model->bundle, true), $scripts[''] ?? []);
    }
    foreach ($commands as $i => $c) {
      $commands[$i]['n'] = $i + 1;
    }
    return $commands;
  }

  /**
   * @param AuditSession|AuditPair $model
   * @return AuditCommandSearch
   */
  private function commandSearch($model)
  {
    return new AuditCommandSearch(['ignoreEntries' => AuditTargetIgnore::forTarget($model->target_id), 'ignoreStartMs' => AuditTargetIgnore::startMs($model->target_id), 'countedFrom' => (array)($model->featureData['exec']['counted_from'] ?? [])]);
  }

  /**
   * The Commands tab of a session or of a pair. With row in the query, only the programs below that row.
   * @param AuditSession|AuditPair $model
   * @param array[] $commands rows of AuditBundle::execList(), each with the key n set to its position
   */
  private function commandList($model, array $commands, array $params)
  {
    $search = $this->commandSearch($model);
    $query = Yii::$app->request->queryParams;
    $row = Yii::$app->request->get('row');
    $params += [
      // the exact entries of the ignore list of the target, the commands of the grid are compared with them
      'ignored' => array_column(array_filter($search->ignoreEntries, function ($e) {
        return !$e['regex'];
      }), 'command'),
      'evidenceRows' => new AuditEvidenceRows($model),
      'commandSearch' => $search,
    ];
    if ($row !== null) {
      if (!is_string($row) || !preg_match('/^p?\d+$/D', $row)) {
        throw new NotFoundHttpException('No such program.');
      }
      return $this->tab('_commands_grid', $params + ['row' => $row, 'commandProvider' => $search->children($commands, $query, $row)]);
    }
    return $this->tab('_commands_tab', $params + ['commands' => $commands, 'commandProvider' => $search->search($commands, $query)]);
  }

  /**
   * The Timeline tab of the view.
   */
  public function actionTimeline($id)
  {
    $model = $this->findModel($id);
    $cache = AuditBundle::chrootCacheDir($model->bundle);
    $timelineRows = AuditBundle::timelineList($cache . '/timeline.jsonl');
    $timelineSearch = new AuditTimelineSearch();
    return $this->tab('_timeline_tab', [
      'timeline' => AuditBundle::cacheContent($cache, 'timeline.txt'),
      'timelineRows' => $timelineRows,
      'evidenceRows' => new AuditEvidenceRows($model),
      'timelineSearch' => $timelineSearch,
      'timelineProvider' => $timelineRows === null ? null : $timelineSearch->search($timelineRows, Yii::$app->request->queryParams),
    ]);
  }

  /**
   * The Analyzer features tab of the view.
   */
  public function actionFeatures($id)
  {
    return $this->tab('_features_tab', ['model' => $this->findModel($id)]);
  }

  /**
   * The Attach session tab of the view: attach to a player and to a target.
   */
  public function actionAttachPlayerTab($id)
  {
    return $this->tab('_attach_player_tab', ['model' => $this->findModel($id)]);
  }

  /**
   * The Session story tab of the view.
   */
  public function actionStory($id)
  {
    $model = $this->findModel($id);
    return $this->storyTab($model);
  }

  /**
   * The Session story tab, of a session or of a pair.
   * @param AuditSession|AuditPair $model
   */
  private function storyTab($model)
  {
    $story = $model->storyData;
    $features = $model->featureData;
    $rows = [];
    $inputs = AuditSession::inputsOf($story, $features);
    foreach ((array)($story['commands'] ?? []) as $i => $c) {
      $rows[] = $this->filterRow($i + 1, $c['t'] ?? 0, (string)($c['chan'] ?? ''), $c['uids'] ?? [], 'c', $c)
        + ['input' => implode(', ', $inputs[$i]), 'inputs' => $inputs[$i],
          'handler' => !in_array('shell handler', $inputs[$i], true) ? null : AuditSession::handlerOf($features, ($story['base_ns'] ?? 0) + (int)round((float)($c['t'] ?? 0) * AuditBundle::NS))];
    }
    $search = new AuditRowSearch('story');
    return $this->tab('_story_tab', [
      'story' => $story,
      'outputSessions' => $this->outputSessions($model),
      'evidenceRows' => new AuditEvidenceRows($model),
      'commandSearch' => $search,
      'commandProvider' => $search->search($rows, Yii::$app->request->queryParams),
      'commandWhat' => AuditRowSearch::whatOptions($rows),
      'commandUid' => AuditRowSearch::uidOptions($rows),
      'commandInput' => AuditRowSearch::inputOptions($rows),
    ]);
  }

  /**
   * @param AuditSession|AuditPair $model
   * @return int[] bundle => session id, the sessions of the model that still have their bundle
   */
  private function outputSessions($model)
  {
    $sessions = $model instanceof AuditPair ? $model->mergedSessions : [$model];
    return ArrayHelper::map(array_filter($sessions, function ($s) {
      return AuditBundle::cacheFile(AuditBundle::bundleDir($s->bundle, true), 'io.jsonl') !== null;
    }), 'bundle', 'id');
  }

  /**
   * A row of the story or summary grids: what the header filters and sorts work on, and the data to show.
   */
  private function filterRow($n, $t, $what, array $uids, $key, array $data)
  {
    $uids = array_map('strval', $uids) ?: ['-'];
    return ['n' => $n, 't' => $t, 'what' => $what, 'uids' => $uids, 'uid' => implode(',', $uids), $key => $data];
  }

  /**
   * The response of a tab: JSON for the tab loader (TabsX), the plain HTML for a Pjax request of
   * a grid of the tab (filter, sort or page).
   */
  private function tab($view, array $params)
  {
    $html = trim($this->renderAjax($view, $params));
    return Yii::$app->request->isPjax ? $html : Json::encode($html);
  }

  /**
   * The Session summary tab of the view.
   */
  public function actionSummary($id)
  {
    $model = $this->findModel($id);
    return $this->summaryTab(AuditBundle::summaryData($model->bundle), $model);
  }

  /**
   * The Session summary tab, of a session or of a pair.
   * @param array|null $summary
   * @param AuditSession|AuditPair $model
   */
  private function summaryTab($summary, $model)
  {
    $rows = [];
    $features = $model->featureData;
    $inputs = AuditSession::lineInputsOf((array)($summary['actions'] ?? []), $model->storyData, $features);
    foreach ((array)($summary['actions'] ?? []) as $i => $a) {
      $whats = null;
      switch ($a['type'] ?? '') {
        case 'web':
          $what = 'web';
          break;
        case 'command':
          // a command with an ancestor that received terminal input
          $what = !empty($a['terminal']) ? 'command (terminal)' : 'command';
          break;
        case 'line':
          // the channel of the line and all its input types
          $whats = array_merge([(string)($a['chan'] ?? '')], $inputs[$i]);
          $what = $whats[0] . ($inputs[$i] ? ' (' . implode(', ', $inputs[$i]) . ')' : '');
          break;
        case 'ssh_connection':
          $what = 'ssh';
          break;
        case 'restart':
          $what = 'restart';
          break;
        default:
          $what = 'ssh login';
      }
      $rows[] = $this->filterRow($i + 1, $a['t'] ?? 0, $what, $a['uids'] ?? [], 'a', $a) + ['whats' => $whats ?? [$what],
        'handler' => empty($a['handler']) ? null : AuditSession::handlerOf($features, ($summary['t0_ns'] ?? 0) + (int)round((float)($a['t'] ?? 0) * AuditBundle::NS))];
    }
    $search = new AuditRowSearch('summary');
    return $this->tab('_summary_tab', [
      'summary' => $summary,
      'outputSessions' => $this->outputSessions($model),
      'evidenceRows' => new AuditEvidenceRows($model),
      'checks' => $this->flagChecks($model, $summary['flags'] ?? []),
      'actionSearch' => $search,
      'actionProvider' => $search->search($rows, Yii::$app->request->queryParams),
      'actionWhat' => AuditRowSearch::whatOptions($rows),
      'actionUid' => AuditRowSearch::uidOptions($rows),
    ]);
  }

  /**
   * Check the flags the summary saw against the treasures of the session target.
   * The target's dynamic_treasures setting decides the form its flags have: encrypted
   * for the player (dynamic_treasures on) or the plain code (off).
   * @param AuditSession|AuditPair $model
   * @param array[] $flags the flags of summary.json
   * @return array[] code => ['treasure' => Treasure|null, 'form' => 'plain'|'encrypted'|null,
   *   'expected' => 'plain'|'encrypted'|null, 'claimed' => claim time|null]
   */
  private function flagChecks($model, array $flags)
  {
    $checks = [];
    $target = $model->target;
    $expected = $target === null ? null : ($target->dynamic_treasures ? 'encrypted' : 'plain');
    $select = ['id', 'name', 'code'];
    $key = Yii::$app->sys->treasure_secret_key;
    if ($model->player_id !== null && $key !== false && $key !== null && $key !== '') {
      $select[] = new \yii\db\Expression(
        'MD5(HEX(AES_ENCRYPT(CONCAT(code, :playerId), :secretKey))) AS encrypted_code',
        [':playerId' => $model->player_id, ':secretKey' => $key]
      );
    }
    $treasures = $model->target_id === null ? [] : Treasure::find()->select($select)->where(['target_id' => $model->target_id])->all();
    foreach ($flags as $f) {
      $code = (string)($f['code'] ?? '');
      $check = ['treasure' => null, 'form' => null, 'expected' => $expected, 'claimed' => null];
      foreach ($treasures as $t) {
        if ($code !== '' && $code === (string)$t->code) {
          $check['treasure'] = $t;
          $check['form'] = 'plain';
        } elseif ($code !== '' && $code === (string)($t->encrypted_code ?? '')) {
          $check['treasure'] = $t;
          $check['form'] = 'encrypted';
        }
        if ($check['treasure'] !== null) {
          break;
        }
      }
      if ($check['treasure'] !== null && $model->player_id !== null) {
        $claim = PlayerTreasure::findOne(['player_id' => $model->player_id, 'treasure_id' => $check['treasure']->id]);
        $check['claimed'] = $claim === null ? null : $claim->ts;
      }
      $checks[$code] = $check;
    }
    return $checks;
  }

  /**
   * The Add abuser entry tab of the view.
   */
  public function actionAbuser($id)
  {
    return Json::encode(trim($this->renderAjax('_abuser_tab', ['model' => $this->findModel($id)])));
  }

  /**
   * All the output of a line of the story or the summary, for the dots after its first lines.
   * @param int $id the session of the line
   * @param string $chan its channel
   * @param int $t its time in ns
   */
  public function actionOutput($id, $chan, $t)
  {
    Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
    $model = $this->findModel($id);
    // the lines of the session, one that repeats many times has all its times only in the summary
    $lines = [(int)$t];
    $summary = AuditBundle::summaryData($model->bundle);
    foreach ([[$model->storyData['commands'] ?? [], $model->storyData['base_ns'] ?? 0], [$summary['actions'] ?? [], $summary['t0_ns'] ?? 0]] as list($rows, $start)) {
      foreach ($rows as $row) {
        if (($row['chan'] ?? '') === $chan) {
          $lines[] = $start + (int)round((float)$row['t'] * AuditBundle::NS);
        }
      }
    }
    $output = AuditBundle::lineOutput(AuditBundle::bundleDir($model->bundle, true), $chan, (int)$t, (string)Yii::$app->request->post('first'), $lines);
    if ($output === null) {
      throw new NotFoundHttpException('The line is not in the bundle.');
    }
    return $output;
  }

  /**
   * Stream a converted replay file. The session is looked up by id and the file name must be one
   * the converter produces, so no request value is used as a path.
   */
  public function actionArtifact($id, $name)
  {
    $model = $this->findModel($id);
    if (!AuditBundle::validArtifactName($name)) {
      throw new NotFoundHttpException('File not found.');
    }
    $file = AuditBundle::cacheFile(AuditBundle::chrootCacheDir($model->bundle), $name);
    if ($file === null) {
      throw new NotFoundHttpException('File not found.');
    }
    if (substr($name, -5) === '.cast') {
      $response = Yii::$app->response->sendFile($file, $name, ['inline' => true, 'mimeType' => 'application/x-asciicast']);
    } else {
      $response = Yii::$app->response->sendFile($file, $model->bundle . '-' . $name, ['mimeType' => 'application/octet-stream']);
    }
    // a gzipped file is sent as it is, the browser unpacks it
    if (substr($file, -3) === '.gz') {
      $response->headers->set('Content-Encoding', 'gzip');
    }
    return $response;
  }

  /**
   * Download the raw session bundle (meta.json, io/exec jsonl, chain.log and
   * any replay casts the sensor tooling wrote next to them) as a zip archive
   * for offline analysis with the ctf-audit python tools. The web interface
   * runs chrooted, so the archive is built from the chroot path.
   */
  public function actionBundle($id)
  {
    $model = $this->findModel($id);
    $dir = AuditBundle::bundleDir($model->bundle, true);
    if (!is_dir($dir)) {
      throw new NotFoundHttpException('The bundle directory does not exist.');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'audit-');
    $zip = new \ZipArchive();
    if ($zip->open($tmp, \ZipArchive::OVERWRITE | \ZipArchive::CREATE) !== true) {
      @unlink($tmp);
      throw new \yii\web\ServerErrorHttpException('Cannot create the bundle archive.');
    }
    foreach (scandir($dir) as $n) {
      $file = $dir . '/' . $n;
      if (is_file($file)) {
        $zip->addFile($file, $n);
      }
    }
    $zip->close();
    register_shutdown_function(function () use ($tmp) { @unlink($tmp); });
    return Yii::$app->response->sendFile($tmp, $model->bundle . '.zip', ['mimeType' => 'application/zip']);
  }

  public function actionReview($id)
  {
    $model = $this->findModel($id);
    $status = (string)Yii::$app->request->post('review_status');
    if (!isset(AuditSession::REVIEW_STATUSES[$status])) {
      throw new \yii\web\BadRequestHttpException('Invalid review status.');
    }
    $model->review_status = $status;
    $model->save(false);
    Yii::$app->session->setFlash('success', 'Review status saved.');
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * A message for the moderator. A pjax request gets the Commands tab again and no redirect, so
   * only an error is kept, for the tab (a flash would show up on the next page).
   */
  private function notify($type, $message)
  {
    if (Yii::$app->request->isPjax) {
      if ($type === 'error') {
        Yii::$app->session->setFlash('audit-commands-notice', $message);
      }
      return;
    }
    Yii::$app->session->setFlash($type, $message);
  }

  /**
   * Where the Commands tab was loaded from, for the ignore buttons to post back with the filter, sort and page of the grid.
   * @param string $action commands or pair-tab
   * @param int $id the id of the session or of the pair
   * @return array
   */
  private function tabState($action, $id, array $extra = [])
  {
    $query = Yii::$app->request->queryParams;
    unset($query['r'], $query['id'], $query['tab'], $query['row'], $query['_pjax']);
    $route = array_merge([$action, 'id' => (int)$id], $extra, $query);
    return ['action' => $action, 'id' => (int)$id, 'route' => $route, 'url' => \yii\helpers\Url::to($route)];
  }

  /**
   * The Commands tab that an ignore button was pressed on.
   * @return array|null the action (commands or pair-tab), the id, the url and the query parameters of the tab
   */
  private function postedTab()
  {
    $req = Yii::$app->request;
    $action = (string)$req->post('tab_action');
    $id = (int)$req->post('tab_id');
    if ($id < 1 || !in_array($action, ['commands', 'pair-tab'], true)) {
      return null;
    }
    // only the url of the tab itself, with any query
    $return = (string)$req->post('return');
    $own = \yii\helpers\Url::to($action === 'commands' ? ['commands', 'id' => $id] : ['pair-tab', 'id' => $id, 'tab' => 'commands']);
    if (strpos($return, $own) !== 0 || !in_array(substr($return, strlen($own), 1), ['', '&', '#'], true)) {
      return null;
    }
    parse_str((string)parse_url($return, PHP_URL_QUERY), $params);
    unset($params['_pjax']);
    return [$action, $id, $return, $params];
  }

  /**
   * The Commands tab of a session or of a pair again, after the pjax post of an ignore button: the
   * grid keeps its filter, sort and page, they come from the url the tab was loaded from.
   * @return string|null the html of the tab, null when the request is not pjax or does not say which tab
   */
  private function commandsTab()
  {
    $req = Yii::$app->request;
    if (!$req->isPjax || ($tab = $this->postedTab()) === null) {
      return null;
    }
    list($action, $id, $return, $params) = $tab;
    $req->setQueryParams($params);
    // the grid builds its filter form, sort and page links from the url and the route of the request:
    // they must be the ones of the tab, not of the ignore button
    $req->setUrl($return);
    return Yii::$app->runAction($this->uniqueId . '/' . $action, $action === 'commands' ? ['id' => $id] : ['id' => $id, 'tab' => 'commands']);
  }

  /**
   * Add a command line of the session to the ignore list of its target, as an exact entry.
   */
  public function actionIgnoreAdd($id)
  {
    $model = $this->findModel($id);
    $cmd = (string)Yii::$app->request->post('cmd');
    if ($model->target_id === null || $cmd === '') {
      throw new \yii\web\BadRequestHttpException('The session has no target or the command is empty.');
    }
    $entry = AuditTargetIgnore::findOne(['target_id' => $model->target_id, 'command' => $cmd]);
    if ($entry !== null) {
      $this->notify('info', 'The target already ignores this command.');
    } else {
      // the binary and the user of the command are posted with it
      $entry = $this->ignoreEntry($model, $cmd, Yii::$app->request->post('exe'), Yii::$app->request->post('uid'));
      if ($entry->save()) {
        $this->notify('success', 'Added to the ignore list of the target, the sessions of the target change when they are imported again with --force=1.');
      } else {
        $this->notify('error', 'Not added: ' . implode(' ', $entry->getErrorSummary(true)));
      }
    }
    return $this->commandsTab() ?? $this->redirect($this->backToView($model));
  }

  /**
   * An unsaved exact entry for a command of the session, it matches only that exe and uid.
   */
  private function ignoreEntry($model, $cmd, $exe, $uid)
  {
    $exe = trim((string)$exe);
    return new AuditTargetIgnore([
      'target_id' => $model->target_id, 'command' => $cmd, 'tree' => 0, 'regex' => 0,
      'exe' => $exe === '' ? null : $exe,
      'uid' => ($uid === null || $uid === '') ? null : $uid,
      'description' => 'Added from the commands of session ' . $model->id . ' by ' . (Yii::$app->user->identity->username ?? 'unknown'),
    ]);
  }

  /**
   * Add the command line of a row of the Commands tab and the ones of every program below it to the ignore list of the
   * target, each as its own exact entry. The commands are taken from the bundle, not from the post.
   */
  public function actionIgnoreAddChildren($id)
  {
    $model = $this->findModel($id);
    $row = Yii::$app->request->post('row');
    $tab = $this->postedTab();
    if ($model->target_id === null || $tab === null || !is_string($row) || !preg_match('/^p?\d+$/D', $row)) {
      throw new \yii\web\BadRequestHttpException('The session has no target or the row is not in the list.');
    }
    $listed = $tab[0] === 'commands' ? $this->findModel($tab[1]) : $this->findPair($tab[1]);
    if ((int)$listed->target_id !== (int)$model->target_id) {
      throw new \yii\web\BadRequestHttpException('The session is not of the target of the list.');
    }
    $search = $this->commandSearch($listed);
    $commands = $search->withChildren($this->commandRows($listed), $tab[3], $row);
    // the list can have changed since the tab was loaded
    if (!$commands || (string)$commands[0]['ns'] !== Yii::$app->request->post('ns')) {
      throw new \yii\web\BadRequestHttpException('The row is not in the list any more, load the tab again.');
    }
    $known = array_flip(array_column($search->ignoreEntries, 'command'));
    // the target has one entry for a command: an exe or a uid that is not the same for all its programs stays empty
    $new = [];
    foreach ($commands as $c) {
      if ($c['cmd'] === '' || isset($known[$c['cmd']])) {
        continue;
      }
      $entry = $new[$c['cmd']] ?? $c;
      foreach (['exe', 'uid'] as $k) {
        $new[$c['cmd']][$k] = $entry[$k] === $c[$k] ? $c[$k] : null;
      }
    }
    $added = 0;
    $errors = [];
    $trans = AuditTargetIgnore::getDb()->beginTransaction();
    try {
      foreach ($new as $cmd => $c) {
        $entry = $this->ignoreEntry($model, (string)$cmd, $c['exe'], $c['uid']);
        if ($entry->save()) {
          $added++;
        } else {
          $errors[] = implode(' ', $entry->getErrorSummary(true));
        }
      }
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      throw $e;
    }
    if ($added) {
      $this->notify('success', $added . ' command(s) added to the ignore list of the target, the sessions of the target change when they are imported again with --force=1.');
    }
    if ($errors) {
      $this->notify('error', count($errors) . ' not added: ' . implode(' ', array_unique($errors)));
    }
    return $this->commandsTab() ?? $this->redirect($this->backToView($model));
  }

  /**
   * Remove an exact command line of the session from the ignore list of its target.
   */
  public function actionIgnoreRemove($id)
  {
    $model = $this->findModel($id);
    $cmd = (string)Yii::$app->request->post('cmd');
    if ($model->target_id === null || $cmd === '') {
      throw new \yii\web\BadRequestHttpException('The session has no target or the command is empty.');
    }
    $n = AuditTargetIgnore::deleteAll(['target_id' => $model->target_id, 'command' => $cmd, 'regex' => 0]);
    $this->notify($n ? 'success' : 'info', $n ? 'Removed from the ignore list of the target, the sessions of the target change when they are imported again with --force=1.' : 'The target did not ignore this command.');
    return $this->commandsTab() ?? $this->redirect($this->backToView($model));
  }

  /**
   * @return int[] the commands of the session that ran more than $min times and that the target does not ignore yet
   */
  private function repeatedCommands($model, $min)
  {
    $rows = AuditBundle::execList(AuditBundle::bundleDir($model->bundle, true));
    $ignored = array_column(array_filter(AuditTargetIgnore::forTarget($model->target_id), function ($e) {
      return !$e['regex'];
    }), 'command');
    return AuditTargetIgnore::repeated($rows, $ignored, $min);
  }

  /**
   * The commands of the session that ran more than a number of times, to pick from for the ignore list of its target.
   */
  public function actionRepeated($id, $min = 3)
  {
    $model = $this->findModel($id);
    if ($model->target_id === null) {
      throw new \yii\web\BadRequestHttpException('The session has no target.');
    }
    $min = max(1, (int)$min);
    return $this->render('repeated', ['model' => $model, 'min' => $min, 'repeated' => $this->repeatedCommands($model, $min)]);
  }

  /**
   * Add the picked commands as exact entries to the ignore list of the target. Only commands that the
   * session lists as repeated are accepted, the posted text is not trusted.
   */
  public function actionRepeatedAdd($id)
  {
    $model = $this->findModel($id);
    if ($model->target_id === null) {
      throw new \yii\web\BadRequestHttpException('The session has no target.');
    }
    $min = max(1, (int)Yii::$app->request->post('min', 3));
    $allowed = $this->repeatedCommands($model, $min);
    $picked = Yii::$app->request->post('cmds', []);
    $added = 0;
    $errors = [];
    foreach (is_array($picked) ? $picked : [] as $cmd) {
      if (!is_string($cmd) || !isset($allowed[$cmd])) {
        continue;
      }
      $entry = new AuditTargetIgnore(['target_id' => $model->target_id, 'command' => $cmd, 'tree' => 0, 'regex' => 0]);
      if ($entry->save()) {
        $added++;
      } else {
        $errors[] = implode(' ', $entry->getErrorSummary(true));
      }
    }
    if ($added) {
      Yii::$app->session->setFlash('success', $added . ' command(s) added to the ignore list of the target, the sessions of the target change when they are imported again with --force=1.');
    }
    if ($errors) {
      Yii::$app->session->setFlash('error', 'Not added: ' . implode(' ', array_unique($errors)));
    }
    if (!$added && !$errors) {
      Yii::$app->session->setFlash('info', 'Nothing was picked.');
    }
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * @return string the page the request came from when it is the view of the session (keeps the grid state), else the view
   */
  private function backToView($model)
  {
    $view = \yii\helpers\Url::to(['view', 'id' => $model->id], true);
    $back = Yii::$app->request->referrer;
    $same = is_string($back) && strpos($back, $view) === 0 && in_array(substr($back, strlen($view), 1), ['', '&', '#'], true);
    return $same ? $back : $view;
  }

  /**
   * Hide the session from the listing, the record and its files are kept.
   */
  public function actionSetDeleted($id)
  {
    $model = $this->findModel($id);
    $model->review_status = 'deleted';
    $model->save(false);
    Yii::$app->session->setFlash('success', 'Session ' . $model->bundle . ' set as deleted.');
    return $this->redirect(Yii::$app->request->referrer ?: ['index']);
  }

  /**
   * Remove the record from the database. The bundle files are kept and the bundle is not imported again.
   */
  public function actionDelete($id)
  {
    $model = $this->findModel($id);
    $bundle = $model->bundle;
    $model->purge();
    Yii::$app->session->setFlash('success', 'Session ' . $bundle . ' deleted from the database, its files are kept.');
    $back = Yii::$app->request->post('back') === 'index' ? null : Yii::$app->request->referrer;
    return $this->redirect($back ?: ['index']);
  }

  /**
   * Apply one operation to every session that matches the filters of the index grid, on all its pages.
   * The filters are posted as AuditSessionSearch[...], the operation as op:
   * set-deleted, delete, verdict:<verdict> or status:<review status>.
   * The delete of the index is refused when the filters match all the sessions.
   */
  public function actionBulk()
  {
    $req = Yii::$app->request;
    $filters = $req->post('AuditSessionSearch', []);
    $filters = is_array($filters) ? $filters : [];
    // posted by the page of a pair: the operation is also for the pair, and the page comes back
    $pair = AuditPair::findOne((int)$req->post('pair'));
    $back = $pair === null ? ['index', 'AuditSessionSearch' => $filters] : ['pair', 'id' => $pair->id, 'review' => $req->post('review') ? 1 : null];
    $op = (string)$req->post('op');
    list($name, $value) = array_pad(explode(':', $op, 2), 2, null);
    if (!(($name === 'set-deleted' || $name === 'delete' || $name === 'reanalyze') && $value === null)
      && !($name === 'verdict' && isset(AuditSession::VERDICTS[$value]))
      && !($name === 'status' && isset(AuditSession::REVIEW_STATUSES[$value]))) {
      Yii::$app->session->setFlash('error', 'Choose an operation.');
      return $this->redirect($back);
    }

    $search = new AuditSessionSearch(['with_suspended' => $pair !== null]);
    $ids = $search->matching(['AuditSessionSearch' => $filters])->select('s.id')->column();
    if ($pair === null && $name === 'delete' && count($ids) === (int)AuditSession::leaveOutSuspended(AuditSession::find(), 'player_id', 'story')->count()) {
      Yii::$app->session->setFlash('error', 'The filters match all the sessions, they cannot all be deleted.');
      return $this->redirect($back);
    }
    $db = AuditSession::getDb();
    $trans = $db->beginTransaction();
    try {
      foreach (array_chunk($ids, 500) as $chunk) {
        if ($name === 'delete') {
          foreach (AuditSession::findAll($chunk) as $m) {
            $m->purge();
          }
        } elseif ($name === 'set-deleted') {
          AuditSession::updateAll(['review_status' => 'deleted'], ['id' => $chunk]);
        } elseif ($name === 'reanalyze') {
          AuditSession::updateAll(['reanalyze' => 1], ['id' => $chunk]);
        } elseif ($name === 'verdict') {
          AuditSession::updateAll(['verdict' => $value], ['id' => $chunk]);
        } else {
          AuditSession::updateAll(['review_status' => $value], ['id' => $chunk]);
        }
      }
      if ($pair !== null && $name === 'verdict') {
        $pair->updateAttributes(['verdict' => $value]);
      } elseif ($pair !== null && $name === 'set-deleted') {
        $pair->markReviewed('deleted');
      } elseif ($pair !== null && $name === 'delete') {
        $pair->delete();
        $back = ['pairs'];
      }
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', 'The operation failed, nothing was changed.');
      return $this->redirect($back);
    }
    Yii::$app->session->setFlash('success', count($ids) . ($name === 'reanalyze' ? ' session(s) queued, the next import analyzes them again.' : ' session(s) updated.'));
    return $this->redirect($back);
  }

  /**
   * Apply one operation to every pair that matches the filters of the merged sessions grid, on all its pages.
   * The filters are posted as AuditPairSearch[...], the operation as op:
   * verdict:<verdict> or status:<review status>, for the pair and its sessions, sessions set as deleted are not changed;
   * delete, the pair only; delete-sessions, the pair and all its sessions, the deleted ones too.
   * The two deletes are refused when the filters match all the pairs.
   * A row of the grid posts row=<pair id> instead of the filters, and the page comes back as it was.
   */
  public function actionBulkPairs()
  {
    $req = Yii::$app->request;
    $filters = $req->post('AuditPairSearch', []);
    $filters = is_array($filters) ? $filters : [];
    $back = ['pairs', 'AuditPairSearch' => $filters];
    $row = (int)$req->post('row');
    if ($row > 0) {
      $filters = ['id' => $row, 'verdict' => '', 'review_status' => ''];
      $back = $req->referrer ?: ['pairs'];
    }
    list($name, $value) = array_pad(explode(':', (string)$req->post('op'), 2), 2, null);
    $delete = ($name === 'delete' || $name === 'delete-sessions') && $value === null;
    if (!$delete && !($name === 'verdict' && isset(AuditSession::VERDICTS[$value]))
      && !($name === 'status' && isset(AuditSession::REVIEW_STATUSES[$value]))) {
      Yii::$app->session->setFlash('error', 'Choose an operation.');
      return $this->redirect($back);
    }

    $pairs = (new AuditPairSearch())->matching(['AuditPairSearch' => $filters])->all();
    if ($delete && count($pairs) === (int)AuditSession::leaveOutSuspended(AuditPair::find())->count()) {
      Yii::$app->session->setFlash('error', 'The filters match all the merged sessions, they cannot all be deleted.');
      return $this->redirect($back);
    }
    $trans = AuditPair::getDb()->beginTransaction();
    try {
      foreach ($pairs as $pair) {
        if ($delete) {
          $this->deletePair($pair, $name === 'delete-sessions');
          continue;
        }
        if ($name === 'verdict') {
          AuditSession::updateAll(['verdict' => $value], ['id' => $pair->keptSessionIds()]);
          $pair->updateAttributes(['verdict' => $value]);
        } else {
          $pair->review($value);
        }
      }
      $trans->commit();
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', 'The operation failed, nothing was changed.');
      return $this->redirect($back);
    }
    Yii::$app->session->setFlash('success', count($pairs) . ' merged session(s) ' . ($delete ? 'deleted.' : 'updated.'));
    return $this->redirect($back);
  }

  /**
   * Delete one pair from the database, and with sessions=1 posted all its sessions too, the deleted ones included.
   */
  public function actionDeletePair($id)
  {
    $pair = $this->findPair($id);
    $trans = AuditPair::getDb()->beginTransaction();
    try {
      $this->deletePair($pair, (bool)Yii::$app->request->post('sessions'));
      $trans->commit();
      Yii::$app->session->setFlash('success', 'Merged session ' . $pair->id . ' deleted.');
    } catch (\Throwable $e) {
      $trans->rollBack();
      Yii::$app->session->setFlash('error', 'The operation failed, nothing was changed.');
    }
    return $this->redirect(Yii::$app->request->referrer ?: ['pairs']);
  }

  /**
   * @param bool $sessions delete the sessions of the pair too, their bundles are not imported again
   */
  private function deletePair(AuditPair $pair, $sessions)
  {
    if ($sessions) {
      foreach (AuditSession::findAll(['player_id' => $pair->player_id, 'target_id' => $pair->target_id]) as $s) {
        $s->purge();
      }
    }
    $pair->delete();
  }

  /**
   * Record the session as an abuser entry of a player.
   */
  public function actionAttach($id)
  {
    return $this->attachAbuser($this->findModel($id), 'audit_session', ['view', 'id' => $id]);
  }

  /**
   * Record the merged sessions of a pair as an abuser entry of a player. With review=1 the next entry of the
   * review queue opens when it is saved, with abuser=1 the entry on top of the page comes back when it is not.
   */
  public function actionAttachPair($id, $review = 0, $abuser = 0)
  {
    return $this->attachAbuser($this->findPair($id), 'audit_pair', ['pair', 'id' => $id, 'review' => $review ? 1 : null, 'abuser' => $abuser ? 1 : null], $review ? ['audit-review/next'] : ['pair', 'id' => $id]);
  }

  /**
   * @param AuditSession|AuditPair $model
   * @param array $back the page to return to
   * @param array|null $saved the page to open when the entry is saved, null for $back
   */
  private function attachAbuser($model, $kind, array $back, $saved = null)
  {
    $req = Yii::$app->request;
    $who = trim((string)$req->post('player'));
    $player = $who === '' ? null : (ctype_digit($who) ? Player::findOne((int)$who) : Player::findOne(['username' => $who]));
    if ($player === null) {
      Yii::$app->session->setFlash('error', 'Player not found.');
      return $this->redirect($back);
    }
    $abuser = Abuser::fromAudit($model, $kind, $player->id, (string)$req->post('title'), (string)$req->post('body'));
    if ($abuser->save()) {
      Yii::$app->session->setFlash('success', 'Added abuser entry #' . $abuser->id . ' for ' . $player->username . '.');
      return $this->redirect($saved ?? $back);
    }
    Yii::$app->session->setFlash('error', implode(' ', $abuser->getErrorSummary(true)));
    return $this->redirect($back);
  }

  /**
   * Set the target of the session.
   */
  public function actionAttachTarget($id)
  {
    $model = $this->findModel($id);
    $post = Yii::$app->request->post('AuditSession', []);
    $tid = is_array($post) ? trim((string)($post['target_id'] ?? '')) : '';
    $target = ctype_digit($tid) ? Target::findOne((int)$tid) : null;
    if ($target === null) {
      Yii::$app->session->setFlash('error', 'Target not found.');
    } else {
      $model->target_id = $target->id;
      $model->save(false);
      Yii::$app->session->setFlash('success', 'Session attached to target ' . $target->name . '.');
    }
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * Set the player of the session, without creating an abuser entry.
   */
  public function actionAttachPlayer($id)
  {
    $model = $this->findModel($id);
    $post = Yii::$app->request->post('AuditSession', []);
    $pid = is_array($post) ? trim((string)($post['player_id'] ?? '')) : '';
    $player = ctype_digit($pid) ? Player::findOne((int)$pid) : null;
    if ($player === null) {
      Yii::$app->session->setFlash('error', 'Player not found.');
    } else {
      $model->player_id = $player->id;
      $model->save(false);
      Yii::$app->session->setFlash('success', 'Session attached to player ' . $player->username . '.');
    }
    return $this->redirect(['view', 'id' => $model->id]);
  }

  /**
   * Change the verdict of the session.
   */
  public function actionVerdict($id)
  {
    $model = $this->findModel($id);
    $verdict = (string)Yii::$app->request->post('verdict');
    if (!isset(AuditSession::VERDICTS[$verdict])) {
      throw new \yii\web\BadRequestHttpException('Invalid verdict.');
    }
    $model->verdict = $verdict;
    $model->save(false);
    Yii::$app->session->setFlash('success', 'Verdict saved.');
    return $this->redirect(['view', 'id' => $model->id]);
  }
}
