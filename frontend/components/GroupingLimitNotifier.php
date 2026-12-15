<?php

namespace app\components;

use Yii;
use yii\db\Expression;
use yii\db\Query;

/**
 * Tells the sales contact when a grouping (player.academic) that has a limit in
 * grouping_limit reaches 90% of its limit and when it is full, so the customer
 * can be contacted before players are turned away.
 *
 * Each notice is sent once, `notified_warning_at` and `notified_full_at` of the
 * limit are set before sending and are cleared when `max_players` changes.
 * The players counted are the same as in GroupingFilterValidator::applyLimit().
 *
 * The notice is rendered from the email template chosen on the limit
 * (`warning_template`, `full_template`), by default `groupLimitWarning` and
 * `groupLimitFull`, and goes by email to the `sales_email` sysconfig key and to
 * the `admin_email` of the limit, and to the Discord webhook of the
 * `sales_discord_webhook` sysconfig key, each only when set.
 * A limit that has ended is ignored.
 */
class GroupingLimitNotifier
{
  /** @var int percent of the limit that sends the first notice */
  const WARNING_PERCENT = 90;

  /** @var string name of the email template of the 90% notice */
  const TEMPLATE_WARNING = 'groupLimitWarning';

  /** @var string name of the email template of the full notice */
  const TEMPLATE_FULL = 'groupLimitFull';

  /**
   * Sends the notice of the grouping when it is due. It never throws.
   * @param int $grouping
   */
  public static function check($grouping)
  {
    try {
      $limit = (new Query())->from('grouping_limit')->where(['grouping' => (int) $grouping])->one();
      if ($limit === false) {
        return;
      }
      $max = (int) $limit['max_players'];
      if ($max <= 0 || ($limit['ends_at'] !== null && strtotime($limit['ends_at']) < time())) {
        return;
      }
      $used = (int) (new Query())->from('player')->where(['academic' => (int) $grouping, 'status' => [8, 9, 10]])->count();
      if ($used >= $max) {
        $full = true;
      } elseif ($used * 100 >= self::WARNING_PERCENT * $max) {
        $full = false;
      } else {
        return;
      }
      $column = $full ? 'notified_full_at' : 'notified_warning_at';
      // claim the notice, only the request that sets the column sends it
      $claimed = Yii::$app->db->createCommand()->update(
        'grouping_limit',
        [$column => new Expression('NOW()')],
        ['and', ['grouping' => (int) $grouping], [$column => null]]
      )->execute();
      if ($claimed !== 1) {
        return;
      }
      if ($full) {
        // a full group does not need the 90% notice later
        Yii::$app->db->createCommand()->update(
          'grouping_limit',
          ['notified_warning_at' => new Expression('NOW()')],
          ['and', ['grouping' => (int) $grouping], ['notified_warning_at' => null]]
        )->execute();
      }
      static::send($limit, $used, $full);
    } catch (\Throwable $e) {
      Yii::error('Grouping limit notice failed: ' . $e->getMessage());
    }
  }

  /**
   * Renders the email template of the notice (the one chosen on the limit, else the default) and sends it to the sales contact,
   * the group administrator of the limit and the Discord webhook, each only when set.
   * The default templates are `groupLimitWarning` and `groupLimitFull` (Content, Email
   * Templates). The title of the template is the subject.
   *
   * @param array $limit the grouping_limit row
   * @param int $used players counted in the grouping
   * @param bool $full true when the grouping is full, false for the 90% notice
   */
  protected static function send(array $limit, $used, $full)
  {
    $default = $full ? self::TEMPLATE_FULL : self::TEMPLATE_WARNING;
    $chosen = trim((string) ($full ? $limit['full_template'] : $limit['warning_template']));
    $tpl = $chosen === '' ? null : \app\modelscli\EmailTemplate::findOne(['name' => $chosen]);
    if ($tpl === null) {
      if ($chosen !== '') {
        Yii::error("Missing email template $chosen of grouping limit {$limit['grouping']}, using $default");
      }
      $tpl = \app\modelscli\EmailTemplate::findOne(['name' => $default]);
    }
    if ($tpl === null) {
      Yii::error("Missing email template $default");
      return;
    }
    $grouping = (int) $limit['grouping'];
    $max = (int) $limit['max_players'];
    $params = [
      'grouping' => $grouping,
      'groupName' => (string) Yii::$app->sys->{'academic_' . $grouping . 'short'},
      'used' => $used,
      'max' => $max,
      'percent' => (int) round($used * 100 / $max),
      'product' => $limit['product_id'] ? (new Query())->select('name')->from('product')->where(['id' => $limit['product_id']])->scalar() : null,
      'endsAt' => $limit['ends_at'],
      'strict' => (bool) $limit['strict'],
      'limit' => $limit,
    ];
    $subject = trim(\app\components\echoCTFView::renderPhpContent('?>' . $tpl->title, $params));
    $html = \app\components\echoCTFView::renderPhpContent('?>' . $tpl->html, $params);
    $txt = \app\components\echoCTFView::renderPhpContent('?>' . $tpl->txt, $params);

    $recipients = [];
    foreach ([Yii::$app->sys->sales_email, $limit['admin_email']] as $address) {
      $address = trim((string) $address);
      if ($address !== '' && !in_array($address, $recipients, true)) {
        $recipients[] = $address;
      }
    }
    foreach ($recipients as $to) {
      try {
        Yii::$app->mailer->compose()
          ->setFrom([Yii::$app->sys->mail_from => Yii::$app->sys->mail_fromName])
          ->setTo($to)
          ->setSubject($subject)
          ->setTextBody($txt)
          ->setHtmlBody($html)
          ->send();
      } catch (\Throwable $e) {
        Yii::error('Grouping limit mail failed: ' . $e->getMessage());
      }
    }

    $webhook = trim((string) Yii::$app->sys->sales_discord_webhook);
    if ($webhook !== '') {
      $ch = curl_init($webhook);
      curl_setopt($ch, CURLOPT_POST, 1);
      curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
      curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['content' => mb_substr('**' . $subject . '**' . "\n" . $txt, 0, 2000)]));
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_TIMEOUT, 5);
      curl_exec($ch);
      curl_close($ch);
    }
  }
}
