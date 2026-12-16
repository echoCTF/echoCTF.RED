Events received from Stripe by the frontend webhook, kept so that they can be inspected and replayed.

The listing displays the following fields:
* `ID`: The unique ID of the entry
* `Type`: The Stripe event type (eg `customer.subscription.updated`)
* `Object ID`: The ID of the Stripe object the event is about
* `Object`: The beginning of the Stripe object that came with the event
* `Event ID`: The Stripe event ID. Empty for entries received before event IDs were stored
* `Error`: Why the event failed to apply. Empty when it was applied
* `Ts`: When the event was received

Use **Failed only** to list the events that failed.

Events that were missed or failed can be replayed from the console with `./frontend/yii webhook/replay`.

The events `checkout.session.completed` and `customer.subscription.created` also mark the promo codes of the promo campaigns (Sales, Promo Campaigns) as redeemed, so both must be enabled on the Stripe webhook endpoint.
