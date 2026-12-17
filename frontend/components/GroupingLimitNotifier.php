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
 * Each notice is sent once. `notified_warning_at` and `notified_full_at` of the
 * limit are set before sending, so two requests cannot send it twice, and are
 * cleared again when nothing could be delivered. They are also cleared when
 * `max_players` changes. The players counted are the same as in
 * GroupingFilterValidator::applyLimit().
 *
 * The notice is rendered from the email template chosen on the limit
 * (`warning_template`, `full_template`), by default `groupLimitWarning` and
 * `groupLimitFull`, and goes by email to the `sales_email` sysconfig key and to
 * the `admin_email` of the limit, and to the Discord webhook of the
 * `sales_discord_webhook` sysconfig key and the `discord_webhook` of the limit,
 * each only when set. `notify_email` and `notify_discord` of the limit turn the
 * two channels on and off.
 * A limit that has ended is ignored.
 *
 * On a web request `queue()` runs the check after the response was sent, with
 * fastcgi_finish_request() under PHP-FPM, so the signup does not wait for the
 * mail and Discord. Without PHP-FPM, and on the console, it runs at once.
 *
 * The backend has the same class (backend/components/GroupingLimitNotifier.php)
 * for the Validate action of Grouping Limits, keep them in sync.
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
   * Run check() after the response of the signup was sent
   * @param int $grouping
   */
  public static function queue($grouping)
  {
    if (!Yii::$app instanceof \yii\web\Application) {
      static::check($grouping);
      return;
    }
    Yii::$app->response->on(\yii\web\Response::EVENT_AFTER_SEND, function () use ($grouping) {
      ignore_user_abort(true);
      if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
      }
      static::check($grouping);
    });
  }

  /**
   * Sends the notice of the grouping when it is due. It never throws.
   * @param int $grouping
   * @return string|null `warning` or `full` when a notice was delivered, null when none was due or none could be delivered
   */
  public static function check($grouping)
  {
    try {
      $limit = (new Query())->from('grouping_limit')->where(['grouping' => (int) $grouping])->one();
      if ($limit === false) {
        return null;
      }
      $max = (int) $limit['max_players'];
      if ($max <= 0 || ($limit['ends_at'] !== null && strtotime($limit['ends_at'] . ' UTC') < time())) {
        return null;
      }
      $used = (int) (new Query())->from('player')->where(['academic' => (int) $grouping, 'status' => [8, 9, 10]])->count();
      if ($used >= $max) {
        $full = true;
      } elseif ($used * 100 >= self::WARNING_PERCENT * $max) {
        $full = false;
      } else {
        return null;
      }
      // nobody to tell (channels off or no address set): nothing is claimed, so setting one later still sends the notice
      $destinations = static::destinations($limit);
      if (!$destinations['mail'] && !$destinations['discord']) {
        return null;
      }
      $column = $full ? 'notified_full_at' : 'notified_warning_at';
      // claim the notice, only the request that sets the column sends it
      $claimed = Yii::$app->db->createCommand()->update(
        'grouping_limit',
        [$column => new Expression('NOW()')],
        ['and', ['grouping' => (int) $grouping], [$column => null]]
      )->execute();
      if ($claimed !== 1) {
        return null;
      }
      if (static::send($limit, $used, $full, $destinations) === 0) {
        // nothing was delivered, release the claim so the next check tries again
        Yii::$app->db->createCommand()->update('grouping_limit', [$column => null], ['grouping' => (int) $grouping])->execute();
        return null;
      }
      return $full ? 'full' : 'warning';
    } catch (\Throwable $e) {
      Yii::error('Grouping limit notice failed: ' . $e->getMessage());
      return null;
    }
  }

  /**
   * @param array $limit the grouping_limit row
   * @return array `mail` the email addresses and `discord` the webhook urls that the limit sends to, empty when the channel is off
   */
  protected static function destinations(array $limit)
  {
    $mail = [];
    foreach ($limit['notify_email'] ? [Yii::$app->sys->sales_email, $limit['admin_email']] : [] as $address) {
      $address = trim((string) $address);
      if ($address !== '' && !in_array($address, $mail, true)) {
        $mail[] = $address;
      }
    }
    $discord = [];
    foreach ($limit['notify_discord'] ? [Yii::$app->sys->sales_discord_webhook, $limit['discord_webhook']] : [] as $webhook) {
      $webhook = trim((string) $webhook);
      if ($webhook !== '' && !in_array($webhook, $discord, true)) {
        $discord[] = $webhook;
      }
    }
    return ['mail' => $mail, 'discord' => $discord];
  }

  /**
   * Renders the email template of the notice (the one chosen on the limit, else the default) and sends it.
   * The default templates are `groupLimitWarning` and `groupLimitFull` (Content, Email
   * Templates). The title of the template is the subject.
   *
   * @param array $limit the grouping_limit row
   * @param int $used players counted in the grouping
   * @param bool $full true when the grouping is full, false for the 90% notice
   * @param array $destinations see destinations()
   * @return int how many emails and Discord messages were delivered
   */
  protected static function send(array $limit, $used, $full, array $destinations)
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
      return 0;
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

    $delivered = 0;
    foreach ($destinations['mail'] as $to) {
      try {
        $sent = Yii::$app->mailer->compose()
          ->setFrom([Yii::$app->sys->mail_from => Yii::$app->sys->mail_fromName])
          ->setTo($to)
          ->setSubject($subject)
          ->setTextBody($txt)
          ->setHtmlBody($html)
          ->send();
        if ($sent) {
          $delivered++;
        } else {
          Yii::error('Grouping limit mail to ' . $to . ' was not sent');
        }
      } catch (\Throwable $e) {
        Yii::error('Grouping limit mail failed: ' . $e->getMessage());
      }
    }
    foreach ($destinations['discord'] as $webhook) {
      try {
        $ch = curl_init($webhook);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['content' => mb_substr('**' . $subject . '**' . "\n" . $txt, 0, 2000)]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status >= 200 && $status < 300) {
          $delivered++;
        } else {
          Yii::error('Grouping limit Discord notice got HTTP ' . $status);
        }
      } catch (\Throwable $e) {
        Yii::error('Grouping limit Discord notice failed: ' . $e->getMessage());
      }
    }
    return $delivered;
  }
}
