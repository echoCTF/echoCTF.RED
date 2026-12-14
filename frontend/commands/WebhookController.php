<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Query;
use app\modules\subscription\actions\WebhookRestAction;

/**
 * Replay the Stripe events the webhook missed or failed to apply, and alert
 * the sales email when some still fail.
 */
class WebhookController extends Controller
{
  /** The event types WebhookRestAction handles */
  const TYPES = [
    'customer.created',
    'customer.deleted',
    'customer.subscription.created',
    'customer.subscription.updated',
    'customer.subscription.deleted',
    'checkout.session.completed',
    'payment_intent.succeeded',
    'charge.refunded',
  ];

  /**
   * Fetch the last $hours of Stripe events and apply the ones that never
   * reached the webhook or that failed. Only events newer than the first
   * stored event_id are considered, older rows do not have one.
   *
   * ./frontend/yii webhook/replay [hours] [dryRun]
   */
  public function actionReplay($hours = 48, $dryRun = 0)
  {
    \Stripe\Stripe::setApiKey(\Yii::$app->sys->stripe_apiKey);
    \Stripe\Stripe::setEnableTelemetry(false);

    $first = (new Query())->from('stripe_webhook')->where(['IS NOT', 'event_id', null])->min('UNIX_TIMESTAMP(ts)');
    if ($first === null) {
      echo "No stored event_id yet, nothing to compare Stripe events with.\n";
      return ExitCode::OK;
    }
    $since = max(time() - intval($hours) * 3600, intval($first));

    $events = [];
    foreach (\Stripe\Event::all(['created' => ['gte' => $since], 'types' => self::TYPES, 'limit' => 100])->autoPagingIterator() as $event) {
      $events[] = $event;
    }
    // Stripe lists the newest first, apply the oldest first
    $events = array_reverse($events);

    $action = new WebhookRestAction('webhook', $this);
    $failed = [];
    foreach ($events as $event) {
      $row = (new Query())->from('stripe_webhook')->where(['event_id' => $event->id])->orderBy(['id' => SORT_DESC])->one();
      $webhookId = null;
      if ($row !== false) {
        if ($row['error'] === null) {
          continue;
        }
        // A later event of the same object that was applied replaces this one
        $superseded = (new Query())->from('stripe_webhook')
          ->where(['type' => $row['type'], 'object_id' => $row['object_id'], 'error' => null])
          ->andWhere(['>', 'id', $row['id']])
          ->exists();
        if ($superseded) {
          continue;
        }
        $webhookId = $row['id'];
      }
      printf("%s %s %s\n", $webhookId === null ? 'missed' : 'failed', $event->id, $event->type);
      if ($dryRun) {
        continue;
      }
      $result = $action->processEvent($event, $webhookId);
      if (isset($result['error'])) {
        $failed[] = sprintf('%s %s: %s', $event->id, $event->type, $result['error']);
        printf("  failed: %s\n", $result['error']);
      }
    }

    if ($failed !== []) {
      $this->alert($failed);
      return ExitCode::UNSPECIFIED_ERROR;
    }
    return ExitCode::OK;
  }

  /**
   * Mail the failed events to the sales email
   */
  protected function alert(array $failed)
  {
    $to = trim((string)\Yii::$app->sys->sales_email);
    if ($to === '') {
      echo "sales_email is empty, no alert sent.\n";
      return;
    }
    try {
      \Yii::$app->mailer->compose()
        ->setFrom([\Yii::$app->sys->mail_from => \Yii::$app->sys->mail_fromName])
        ->setTo($to)
        ->setSubject(sprintf('Stripe webhook: %d event(s) failed', count($failed)))
        ->setTextBody(implode("\n", $failed))
        ->send();
    } catch (\Throwable $e) {
      Yii::error($e->getMessage());
      echo "Failed to send the alert: ", $e->getMessage(), "\n";
    }
  }
}
