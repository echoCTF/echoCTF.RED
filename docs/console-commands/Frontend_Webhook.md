# Frontend Webhook command

* `webhook/replay`: Replay the Stripe events that the webhook missed or failed to apply

## Replay

Stripe retries an undelivered event for up to three days in live mode and then stops. This command covers what the retries do not: events that never reached the webhook (for example after an outage longer than that) and events that failed and are no longer retried.

Usage: `./frontend/yii webhook/replay [hours] [dryRun]`

1. `hours`: how far back to look, default 48. Stripe keeps events for a limited time, so older ones cannot be replayed
2. `dryRun`: pass `1` to only print what would be replayed
3. The webhook stores the Stripe `event_id` of every event it receives, and the `error` of the ones that failed (run `./backend/yii migrate-sales` for these columns)
4. Only events newer than the first stored `event_id` are considered, older rows have none. With no stored `event_id` yet the command does nothing
5. The events handled by the webhook are fetched from Stripe, oldest first
6. An event with no stored row is printed as `missed` and applied
7. An event whose latest row has an error is printed as `failed` and applied again. It is skipped when a later event of the same object was applied successfully
8. An event whose latest row has no error is skipped
9. The events are applied by the same code as the webhook (`WebhookRestAction::processEvent()`), a failure is stored on the `stripe_webhook` row, visible under Sales -> Webhooks
10. When an event still fails, the command exits with an error and mails the failures to the `sales_email` sysconfig key (nothing is mailed when it is empty)

Stripe is not told about replayed events and keeps retrying them within its three days, so within that window leave the retries to Stripe.
