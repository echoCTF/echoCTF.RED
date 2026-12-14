The reasons players gave when canceling a subscription, one entry per subscription.

The listing displays the following fields:
* `ID`: The unique ID of the entry
* `Username`: The player
* `Subscription ID`: The Stripe subscription, links to it on the Stripe dashboard
* `Reason`: Why the subscription was canceled, as reported by Stripe
* `Feedback`: The reason the player picked
* `Comment`: The comment the player left
* `Created At`: When the cancellation was requested
* `Updated At`: When the entry was last refreshed

Stripe only asks for a reason when the player cancels through the Stripe customer portal with **Cancellation reason** enabled. Cancellations that Stripe already has are pulled with `./backend/yii sales/pull-cancellations`.

**Truncate** empties the table.
