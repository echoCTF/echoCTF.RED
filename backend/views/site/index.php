<?php

use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use app\modules\gameplay\models\Target;
use app\modules\gameplay\models\Finding;
use app\modules\gameplay\models\Treasure;
use app\modules\gameplay\models\Challenge;
use app\modules\gameplay\models\Question;
use app\modules\frontend\models\Player;
use app\modules\frontend\models\Team;
use app\modules\activity\models\Report;
use app\modules\activity\models\Notification;
use app\modules\activity\models\Stream;
use app\modules\activity\models\PlayerTreasure;
use app\modules\activity\models\PlayerTargetHelp;
use app\modules\activity\models\PlayerFinding;
use app\modules\activity\models\PlayerQuestion;
use app\modules\activity\models\Writeup;
use app\modules\activity\models\PlayerScore;
use app\widgets\statscard\StatsCardModel;

if (!Yii::$app->user->isGuest) {
  $this->params['fluid'] = true;
  $pendingNames = \app\modules\frontend\models\Grouping::find()->where(['or', ['not', ['pending_name' => null]], ['not', ['pending_short' => null]]])->count();
  $pendingFilters = \app\modules\frontend\models\GroupingFilterRequest::find()->where(['status' => 'pending'])->count();
  // Short-lived cache for heavy dashboard counters
  $cachedCount = fn(string $key, callable $fn) => Yii::$app->cache->getOrSet(['dashboard-count', $key], $fn, 30);
  $presence = \app\modules\frontend\models\PlayerQuery::presenceCounts();
  $wsCount = (new \app\services\WsServerClient(Yii::$app->params['serverPublisher']))->count();
  $lastHeadshot = \app\modules\activity\models\Headshot::find()->select(['headshot.*'])->orderBy(['created_at' => SORT_DESC])->limit(1)->one();
}

?>
<div class="site-index">
  <h2 class="text-center">echoCTF Management interface</h1>
    <?php if (Yii::$app->user->isGuest) : ?>
      <div class="mt-4 p-5 rounded text-center">
        <p><img class="rounded" src="/images/logo.png" width="40%" /></p>
      </div>
    <?php endif; ?>

    <div class="body-content">
      <?php if (!Yii::$app->user->isGuest) : ?>
        <div class="row">
          <div class="col-xl col-lg-6">
            <?= StatsCardModel::widget([
              'icon' => 'fas fa-skull',
              'color' => 'danger',
              'modelClass' => 'app\modules\activity\models\Headshot',
              'title' => Html::a('Headshots', ['/activity/headshot/index'])
            ]) ?>
          </div>
          <div class="col-xl col-lg-6">
            <?= StatsCardModel::widget([
              'icon' => 'fas fa-users',
              'color' => 'warning',
              'modelClass' => 'app\modules\frontend\models\Player',
              'field' => 'created',
              'total' => '<abbr title="Total">' . number_format(intval(Player::find()->count())) . '</abbr> <small class="text-muted"><abbr title="Active">' . number_format(Player::find()->where(['active' => 1])->count()) . '</abbr></small>',
              'title' => Html::a('Players', ['/frontend/player/index'])
            ]); ?>
          </div>
          <div class="col-xl col-lg-6">
            <?= StatsCardModel::widget([
              'icon' => 'fas fa-clipboard-list',
              'color' => 'info',
              'modelClass' => 'app\modules\activity\models\Stream',
              'field' => 'ts',
              'title' => Html::a('Stream', ['/activity/stream/index'])
            ]); ?>
          </div>
          <div class="col-xl col-lg-6">
            <?= StatsCardModel::widget([
              'icon' => 'fas fa-question-circle',
              'color' => 'success',
              'modelClass' => 'app\modules\activity\models\PlayerTargetHelp',
              'title' => Html::a('Activated Help', ['/activity/player-target-help/index'])
            ]); ?>
          </div>
          <div class="col-xl col-lg-6">
            <div class="card card-stats h-100 mb-4 mb-xl-0">
              <div class="card-body">
                <div class="row">
                  <div class="col">
                    <h5 class="card-title text-uppercase text-muted mb-0"><?= Html::a('Connected players', ['/activity/ws-player/index']) ?></h5>
                    <span class="h2 font-weight-bold mb-0"><?= $wsCount === null ? 'n/a' : number_format($wsCount['players']) ?></span>
                  </div>
                  <div class="col-auto">
                    <div class="icon icon-shape bg-primary text-white rounded-circle shadow">
                      <i class="fas fa-plug"></i>
                    </div>
                  </div>
                </div>
                <p class="mt-3 mb-0 text-muted text-sm">
                  <span class="text-nowrap"><?= $wsCount === null ? 'ws-server unavailable' : number_format($wsCount['connections']) . ' connections' ?></span>
                </p>
              </div>
            </div>
          </div>
          <div class="col-xl col-lg-6">
            <div class="card card-stats h-100 mb-4 mb-xl-0">
              <div class="card-body">
                <div class="row">
                  <div class="col">
                    <h5 class="card-title text-uppercase text-muted mb-0"><?= Html::a('Group approvals', ['/frontend/grouping/index']) ?></h5>
                    <span class="h2 font-weight-bold mb-0"><?= number_format($pendingNames + $pendingFilters) ?></span>
                  </div>
                  <div class="col-auto">
                    <div class="icon icon-shape bg-danger text-white rounded-circle shadow">
                      <i class="fas fa-user-check"></i>
                    </div>
                  </div>
                </div>
                <p class="mt-3 mb-0 text-muted text-sm">
                  <span class="text-nowrap"><?= number_format($pendingNames) ?> names, <?= number_format($pendingFilters) ?> filters</span>
                </p>
              </div>
            </div>
          </div>
        </div>
        <br />
        <div class="row">
          <div class="col-lg-3">
            <h2>System</h2>
            <p>
            <ul>
              <li><?= Html::a('Players &raquo;', ['/frontend/player']) ?>: <abbr title="Total players"><?= Player::find()->count() ?></abbr> / <abbr title="Active players"><?= Player::find()->where(['active' => 1])->count() ?></abbr> / <abbr title="Online"><?= $presence['online'] ?></abbr> / <abbr title="On VPN"><?= $presence['ovpn'] ?></abbr>
                <?php if (Yii::$app->sys->subscriptions_menu_show === true): ?>
              <li><?= Html::a('Subscriptions &raquo;', ['/sales/default/index']) ?>:
                <abbr title="Total Subscription"><?= \app\modules\sales\models\PlayerSubscription::find()->count(); ?></abbr> / <abbr title="Active"><?= \app\modules\sales\models\PlayerSubscription::find()->active()->count() ?></abbr> / <abbr title="VIP"><?= \app\modules\sales\models\PlayerSubscription::find()->vip()->active()->count() ?></abbr>
              </li>
            <?php endif; ?>

            <li><?= Html::a('Teams &raquo;', ['/frontend/team']) ?>: <?= Team::find()->count() ?>
            <li><?= Html::a('Targets &raquo;', ['/infrastructure/target']) ?>: <?= Target::find()->count() ?> / <?= Target::find()->where(['active' => 1])->count() ?>
            <li><?= Html::a('Challenges &raquo;', ['/gameplay/challenge']) ?>: <?= Challenge::find()->count() ?>
            <li><?= Html::a('Questions &raquo;', ['/gameplay/question']) ?>: <?= Question::find()->count() ?> / <?= (int) (new \yii\db\Query())->from('question')->sum('points'); ?>pts
            <li><?= Html::a('Findings &raquo;', ['/gameplay/finding']) ?>: <?= Finding::find()->count() ?> / <?= (int) (new \yii\db\Query())->from('finding')->sum('points'); ?>pts
            <li><?= Html::a('Treasures &raquo;', ['/gameplay/treasure']) ?>: <?= Treasure::find()->count() ?> / <?= (int) (new \yii\db\Query())->from('treasure')->sum('points'); ?>pts
            </ul>
            </p>
          </div>
          <div class="col">
            <h2>Activity</h2>
            <p>
            <ul>
              <li><?= Html::a('Player Score &raquo;', ['/activity/player-score']) ?>: <abbr title="Players with non zero scores"><?= PlayerScore::find()->where(['>', 'points', 0])->count() ?></abbr> / <abbr title="Players with zero scores"><?= PlayerScore::find()->where(['points' => 0])->count() ?></abbr>
              <li><?= Html::a('Activated Help &raquo;', ['/activity/player-target-help']) ?>: <abbr title="Total activated player target writeups"><?= PlayerTargetHelp::find()->count() ?></abbr>
                / <abbr title="Contributed Writeups"><?= Writeup::find()->count() ?></abbr> / <abbr title="Pending Writeups"><?= Writeup::find()->byStatus('pending')->count(); ?>
              <li><?= Html::a('Player Treasures &raquo;', ['/activity/player-treasure']) ?>: <abbr title="Total player treasure records"><?= $cachedCount('PlayerTreasure', fn() => (int) PlayerTreasure::find()->count()) ?></abbr> / <abbr title="Distinct players on player treasure"><?= $cachedCount('player_treasure.player_id', fn() => (int) (new \yii\db\Query())->from('player_treasure')->count('DISTINCT [[player_id]]')) ?></abbr> / <abbr title="Distinct treasure on player treasure"><?= $cachedCount('player_treasure.treasure_id', fn() => (int) (new \yii\db\Query())->from('player_treasure')->count('DISTINCT [[treasure_id]]')) ?></abbr>
              <li><?= Html::a('Player Findings &raquo;', ['/activity/player-finding']) ?>: <abbr title="Total player finding records"><?= $cachedCount('PlayerFinding', fn() => (int) PlayerFinding::find()->count()) ?></abbr> / <abbr title="Distinct players on player finding"><?= $cachedCount('player_finding.player_id', fn() => (int) (new \yii\db\Query())->from('player_finding')->count('DISTINCT [[player_id]]')) ?></abbr> / <abbr title="Distinct finding on player finding"><?= $cachedCount('player_finding.finding_id', fn() => (int) (new \yii\db\Query())->from('player_finding')->count('DISTINCT [[finding_id]]')) ?></abbr>
              <li><?= Html::a('Player Questions &raquo;', ['/activity/player-question']) ?>: <abbr title="Total player question records"><?= $cachedCount('PlayerQuestion', fn() => (int) PlayerQuestion::find()->count()) ?></abbr> / <abbr title="Distinct players on player question"><?= $cachedCount('player_question.player_id', fn() => (int) (new \yii\db\Query())->from('player_question')->count('DISTINCT [[player_id]]')) ?></abbr> / <abbr title="Distinct question on player question"><?= $cachedCount('player_question.question_id', fn() => (int) (new \yii\db\Query())->from('player_question')->count('DISTINCT [[question_id]]')) ?></abbr>
              <li><?= Html::a('Notifications &raquo;', ['/activity/notification']) ?>: <abbr title="Total Notifications"><?= Notification::find()->count() ?></abbr> / <abbr title="Pending Notifications"><?= Notification::find()->where("[[archived]]=0")->count() ?></abbr>
            </ul>
            </p>
          </div>
          <div class="col">
            <h2>Infrastructure</h2>
            <p>
            <ul>
              <li><?= Html::a('Instances &raquo;', ['/infrastructure/target-instance/index']) ?>: <?= \app\modules\infrastructure\models\TargetInstance::find()->count() ?>
              <li><?= Html::a('On Demand &raquo;', ['/infrastructure/target-ondemand/index']) ?>: <abbr title="Total targets on demand" ?><?= \app\modules\gameplay\models\TargetOndemand::find()->count() ?></abbr> / <abbr title="Powered on"><?= \app\modules\gameplay\models\TargetOndemand::find()->powered()->count() ?></abbr>
              <li><?= Html::a('Schedules &raquo;', ['/infrastructure/network-target-schedule/index']) ?>: <?= \app\modules\infrastructure\models\NetworkTargetSchedule::find()->count() ?>
            </ul>
            </p>
          </div>
          <?php if (Yii::$app->user->identity->isAdmin) : ?>
            <?php
            $auditBy = fn(string $table, string $column) => \app\modules\moderation\models\AuditSession::leaveOutSuspended((new \yii\db\Query())->select('COUNT(*)')->from($table), 'player_id', $table === 'audit_session' ? 'story' : null)->groupBy($column)->indexBy($column)->column();
            // the total, then one number for each value of $names, in their order
            $auditCounts = function (array $counts, array $names) {
              $out = ['<abbr title="Total">' . array_sum($counts) . '</abbr>'];
              foreach ($names as $value => $name) {
                $out[] = '<abbr title="' . Html::encode($name) . '">' . (int) ($counts[$value] ?? 0) . '</abbr>';
              }
              return implode(' / ', $out);
            };
            $statuses = \app\modules\moderation\models\AuditSession::REVIEW_STATUSES;
            ?>
            <div class="col">
              <h2>Audit</h2>
              <p>
              <ul>
                <li><?= Html::a('Audit Review &raquo;', ['/moderation/audit-review/index']) ?>: <abbr title="Merged sessions waiting for a review"><?= \app\modules\moderation\models\AuditReviewSearch::waiting() ?></abbr>
                <li><?= Html::a('Merged Sessions &raquo;', ['/moderation/audit/pairs']) ?>: <?= $auditCounts($auditBy('audit_pair', 'review_status'), $statuses) ?>
                <li><?= Html::a('Sessions &raquo;', ['/moderation/audit/index']) ?>: <?= $auditCounts($auditBy('audit_session', 'review_status'), $statuses) ?>
                <li><?= Html::a('Verdicts &raquo;', ['/moderation/audit/pairs']) ?>: <?= $auditCounts($auditBy('audit_pair', 'verdict'), \app\modules\moderation\models\AuditSession::VERDICTS) ?>
                <li><?= Html::a('Purged Sessions &raquo;', ['/moderation/audit-deleted/index']) ?>: <?= (new \yii\db\Query())->from('audit_session_deleted')->count() ?>
              </ul>
              </p>
            </div>
          <?php endif; ?>
          <div class="col">
            <h2>Last entries</h2>
            <p>
              <?= Html::ul(ArrayHelper::map(Report::find()->where(['status' => 'pending'])->all(), 'id', function ($model) {
                return Html::a($model['title'], ['activity/report/view', 'id' => $model['id']]);
              }), ['encode' => false]) ?>
            </p>
            <p>
              <?php $lastPlayer = Player::find()->limit(1)->orderBy('id desc')->one(); ?>
              <?php if ($lastPlayer !== null) : ?>
                <?php
                echo Html::a(sprintf('Player %d: <abbr title="%s" class="text-%s">%s</abbr> <sub>%s</sub>', $lastPlayer->id, Html::encode($lastPlayer->email), $lastPlayer->active ? 'success' : "danger", Html::encode($lastPlayer->username), Yii::$app->formatter->asRelativeTime($lastPlayer->created)), ['/frontend/profile/view-full', 'id' => $lastPlayer->profile->id]) ?><br />
              <?php endif; ?>
              <?php if ($lastHeadshot): ?>
                <?= Html::a('Headshot &raquo;', ['/activity/headshot/view', 'player_id' => $lastHeadshot->player_id, 'target_id' => $lastHeadshot->target_id]) ?>: <?= sprintf("%s on %s <sub>%s</sub>", Html::a($lastHeadshot->player->username, ['/frontend/profile/view-full', 'id' => $lastHeadshot->player->profile->id]), Html::encode($lastHeadshot->target->name), \Yii::$app->formatter->asRelativeTime($lastHeadshot->created_at)) ?><br />
              <?php endif; ?>
              <?php $smsg = Stream::find()->select('stream.*,TS_AGO(stream.ts) as ts_ago')->limit(1)->orderBy('id desc')->one(); ?>
              <?php if ($smsg !== null) : ?>
                <?= Html::a(sprintf("Stream %d: %s %s", $smsg->id, $smsg->formatted, $smsg->ts_ago), ['/activity/stream/view', 'id' => $smsg->id]) ?>
              <?php endif; ?>
            </p>

          </div>
        </div>
      <?php endif; ?>
    </div>
</div>