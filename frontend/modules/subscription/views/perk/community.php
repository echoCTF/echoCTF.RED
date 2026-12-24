<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $grouping app\models\Grouping */
/* @var $members app\models\Player[] */

$title = Yii::t('app', 'Configure: {perkName}', ['perkName' => $grouping->product->name ?? 'Community']);
$this->title = Yii::$app->sys->event_name . ' ' . $title;
$this->_url = Url::to([null], 'https');
$this->_fluid = '-fluid';
$action = ['/subscription/perk/community'];

$used = $grouping->seatsUsed;
$seats = $grouping->seats;
$invites = $grouping->unusedInvites;
$free = $seats === null ? null : max(0, $seats - $used - count($invites));

$requests = $grouping->filterRequests;
$filters = [
  'CIDR' => [
    'label' => Yii::t('app', 'IP address or range'),
    'help' => Yii::t('app', 'People who sign up from this address or range join your group.'),
    'placeholder' => '192.168.1.0/24',
  ],
  'EMAIL' => [
    'label' => Yii::t('app', 'Email domain'),
    'help' => Yii::t('app', 'People who sign up with an email at exactly this domain join your group. Subdomains do not count.'),
    'placeholder' => 'example.com',
  ],
  'USERNAME' => [
    'label' => Yii::t('app', 'Username prefix'),
    'help' => Yii::t('app', 'People whose username starts with this join your group. Letters and numbers only.'),
    'placeholder' => 'acme',
  ],
];
$filters = array_filter($filters, function ($type) use ($grouping) {
  return $grouping->filterEnabled($type);
}, ARRAY_FILTER_USE_KEY);
$badges = [
  'pending' => ['badge-warning', Yii::t('app', 'Waiting for approval')],
  'approved' => ['badge-success', Yii::t('app', 'Approved')],
  'rejected' => ['badge-danger', Yii::t('app', 'Rejected')],
];
$tip = function ($text) {
  return Html::tag('i', 'help_outline', ['class' => 'material-icons text-primary', 'style' => 'font-size:18px;vertical-align:middle;cursor:help', 'data-toggle' => 'tooltip', 'data-boundary' => 'viewport', 'title' => $text]);
};
?>
<div class="community-index">
  <div class="body-content">
    <h2><?= Html::encode($title) ?></h2>
    <p class="lead"><?= Yii::t('app', 'This is your own group. Name it, invite people to it and manage who is in it.') ?></p>

    <div class="row">
      <div class="col-lg-6">
        <div class="card bg-dark">
          <div class="card-header card-header-primary">
            <h4 class="card-title"><?= Yii::t('app', 'Group name') ?></h4>
            <p class="card-category"><?= Yii::t('app', 'An admin reviews new names. You get a notification with the answer.') ?></p>
          </div>
          <div class="card-body">
            <p>
              <?= Yii::t('app', 'Current name') ?>: <b><?= Html::encode($grouping->name) ?></b><br>
              <?= Yii::t('app', 'Current short name') ?>: <b><?= Html::encode($grouping->short) ?></b>
            </p>
            <?php if ($grouping->pending_name !== null || $grouping->pending_short !== null) : ?>
              <p>
                <span class="badge badge-warning"><?= Yii::t('app', 'Waiting for approval') ?></span>
                <?= Html::encode(trim($grouping->pending_name . ' / ' . $grouping->pending_short, ' /')) ?>
              </p>
            <?php endif; ?>
            <?= Html::beginForm($action, 'post') ?>
            <?= Html::hiddenInput('do', 'name') ?>
            <div class="form-group">
              <div class="d-flex align-items-center">
                <label for="community-name" class="mb-0 mr-1"><?= Yii::t('app', 'New name') ?></label>
                <?= $tip(Yii::t('app', 'The full name of your group. It must not be taken by another group.')) ?>
              </div>
              <?= Html::textInput('name', $grouping->pending_name, ['id' => 'community-name', 'class' => 'form-control', 'maxlength' => 32, 'pattern' => '[A-Za-z]{3,32}', 'required' => true]) ?>
              <small class="form-text text-muted"><?= Yii::t('app', '3 to 32 letters, A to Z only, no spaces.') ?></small>
            </div>
            <div class="form-group">
              <div class="d-flex align-items-center">
                <label for="community-short" class="mb-0 mr-1"><?= Yii::t('app', 'New short name') ?></label>
                <?= $tip(Yii::t('app', 'Used where there is little room for the full name.')) ?>
              </div>
              <?= Html::textInput('short', $grouping->pending_short, ['id' => 'community-short', 'class' => 'form-control', 'maxlength' => 8, 'pattern' => '[A-Za-z]{3,8}', 'required' => true]) ?>
              <small class="form-text text-muted"><?= Yii::t('app', '3 to 8 letters, A to Z only, no spaces.') ?></small>
            </div>
            <?= Html::submitButton(Yii::t('app', 'Submit for approval'), ['class' => 'btn btn-primary']) ?>
            <?= Html::endForm() ?>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="card bg-dark">
          <div class="card-header card-header-info">
            <h4 class="card-title"><?= Yii::t('app', 'Members') ?></h4>
            <p class="card-category">
              <?= $seats === null
                ? Yii::t('app', '{used} seats used', ['used' => $used])
                : Yii::t('app', '{used} of {seats} seats used, you included', ['used' => $used, 'seats' => $seats]) ?>
            </p>
          </div>
          <div class="card-body">
            <?php if ($seats > 0) : ?>
              <div class="progress">
                <div class="progress-bar bg-info" role="progressbar" style="width: <?= min(100, (int) round($used * 100 / $seats)) ?>%" aria-valuenow="<?= (int) $used ?>" aria-valuemin="0" aria-valuemax="<?= (int) $seats ?>"></div>
              </div>
            <?php endif; ?>
            <table class="table table-hover">
              <thead>
                <tr>
                  <th><?= Yii::t('app', 'Player') ?></th>
                  <th class="text-right"><?= $tip(Yii::t('app', 'Removing a player frees their seat. They also leave their team, and a team they own is deleted.')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($members as $member) : ?>
                  <tr>
                    <td><?= Html::encode($member->username) ?></td>
                    <td class="text-right">
                      <?php if ((int) $member->id === (int) $grouping->player_id) : ?>
                        <span class="badge badge-primary"><?= Yii::t('app', 'Owner') ?></span>
                      <?php else : ?>
                        <?= Html::a(Yii::t('app', 'Remove'), $action, [
                          'class' => 'btn btn-sm btn-danger',
                          'data' => [
                            'method' => 'post',
                            'params' => ['do' => 'remove', 'id' => $member->id],
                            'confirm' => Yii::t('app', 'Remove this member? They are also removed from their team, and if they own the team the team is deleted.'),
                          ],
                        ]) ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="card bg-dark">
      <div class="card-header card-header-success">
        <h4 class="card-title"><?= Yii::t('app', 'Invite links') ?></h4>
        <p class="card-category"><?= Yii::t('app', 'Send one link to each person you want in your group.') ?></p>
      </div>
      <div class="card-body">
        <ul>
          <li><?= Yii::t('app', 'Each link works once, for a new sign up or an existing account.') ?></li>
          <li><?= Yii::t('app', 'An unused link holds a seat until it is used or revoked.') ?></li>
        </ul>
        <?php if ($invites === []) : ?>
          <p class="text-muted"><?= Yii::t('app', 'You have no unused links.') ?></p>
        <?php else : ?>
          <?php foreach ($invites as $invite) : ?>
            <?php $link = Url::to(['/invite/join', 'token' => $invite->token], true); ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between border-bottom border-secondary py-1">
              <code style="word-break: break-all"><?= Html::encode($link) ?></code>
              <div class="text-nowrap">
                <?= Html::a(Yii::t('app', 'Copy'), $link, ['class' => 'btn btn-sm btn-info copy-to-clipboard', 'swal-data' => Yii::t('app', 'Copied to clipboard'), 'data-toggle' => 'tooltip', 'data-boundary' => 'viewport', 'title' => Yii::t('app', 'Copy the link to the clipboard')]) ?>
                <?= Html::a(Yii::t('app', 'Revoke'), $action, ['class' => 'btn btn-sm btn-warning', 'data-toggle' => 'tooltip', 'data-boundary' => 'viewport', 'title' => Yii::t('app', 'Delete the link and free its seat'), 'data' => ['method' => 'post', 'params' => ['do' => 'revoke', 'id' => $invite->id]]]) ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($free === 0) : ?>
          <?= Html::button(Yii::t('app', 'Create invite link'), ['class' => 'btn btn-success', 'disabled' => true]) ?>
          <small class="text-warning"><?= Yii::t('app', 'No free seats. Revoke a link or remove a member first.') ?></small>
        <?php else : ?>
          <?= Html::a(Yii::t('app', 'Create invite link'), $action, ['class' => 'btn btn-success', 'data' => ['method' => 'post', 'params' => ['do' => 'invite']]]) ?>
          <?php if ($free !== null) : ?>
            <small class="text-muted"><?= Yii::t('app', 'You can create {free} more.', ['free' => $free]) ?></small>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($filters !== []) : ?>
      <div class="card bg-dark">
        <div class="card-header card-header-warning">
          <h4 class="card-title"><?= Yii::t('app', 'Automatic join on sign up') ?></h4>
          <p class="card-category"><?= Yii::t('app', 'Let new sign ups that match a rule join your group without an invite link.') ?></p>
        </div>
        <div class="card-body">
          <ul>
            <li><?= Yii::t('app', 'An admin reviews each rule before it works.') ?></li>
            <li><?= Yii::t('app', 'One rule of each kind. You can send another one only if it is rejected.') ?></li>
            <li><?= Yii::t('app', 'Only new sign ups are affected, existing players stay where they are.') ?></li>
            <li><?= Yii::t('app', 'Nobody is added when all seats are taken.') ?></li>
          </ul>
          <div class="row">
            <?php foreach ($filters as $type => $filter) : ?>
              <?php
              $request = $requests[$type] ?? null;
              $status = $request['status'] ?? null;
              ?>
              <div class="col-lg-4 d-flex flex-column">
                <h4><?= Html::encode($filter['label']) ?> <?= $tip($filter['help']) ?></h4>
                <p class="text-muted"><?= Html::encode($filter['help']) ?></p>
                <div class="mt-auto">
                <?php if ($request !== null) : ?>
                  <p>
                    <span class="badge <?= $badges[$status][0] ?? 'badge-secondary' ?>"><?= Html::encode($badges[$status][1] ?? $status) ?></span>
                    <code><?= Html::encode($request['value']) ?></code>
                  </p>
                <?php endif; ?>
                <?php if (($status ?? 'rejected') === 'rejected') : ?>
                  <?= Html::beginForm($action, 'post') ?>
                  <?= Html::hiddenInput('do', 'filter') ?>
                  <?= Html::hiddenInput('type', $type) ?>
                  <?php if ($type === 'CIDR') : ?>
                    <?= Html::button(Yii::t('app', 'Add my current IP'), ['class' => 'btn btn-sm btn-info', 'onclick' => 'document.getElementById("filter-CIDR").value=' . json_encode((string) Yii::$app->request->userIp)]) ?>
                  <?php endif; ?>
                  <div class="form-group">
                    <?= Html::textInput('value', '', ['class' => 'form-control', 'maxlength' => 100, 'required' => true, 'id' => 'filter-' . $type, 'placeholder' => Yii::t('app', 'e.g. {example}', ['example' => $filter['placeholder']]), 'aria-label' => $filter['label']]) ?>
                  </div>
                  <?= Html::submitButton(Yii::t('app', 'Submit for approval'), ['class' => 'btn btn-primary']) ?>
                  <?= Html::endForm() ?>
                <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
