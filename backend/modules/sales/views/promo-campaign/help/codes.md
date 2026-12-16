The codes of one promo campaign, one for each player.

## Columns

* `Player`: the player the code was generated for, the one that gets it in the mailing
* `Code`: the Stripe promotion code, single use, not case sensitive
* `Created`: when the code was created in Stripe
* `Redeemed at`: when the Stripe webhook recorded the use, empty while unused
* `Redeemed by`: the player that paid with the code. When it is not the player the code was made for the label `another player` is shown, the code was passed on
* `Stripe object`: the checkout session or the subscription that used the code

## How a use is recorded

1. The player pays with the code. For a subscription Stripe applies the discount to the first invoice, for a one-off purchase to the checkout session.
2. The Stripe webhook receives `customer.subscription.created` (active) or `checkout.session.completed` (paid). Both must be enabled on the webhook endpoint.
3. The platform reads the promotion code of the purchase from Stripe, finds it here and sets `Redeemed at`, `Redeemed by` and `Stripe object`. A code is recorded once, later events for the same code change nothing.
4. The player that paid is the player of the Stripe customer, for a checkout session the player it was started for.
5. The Discord sales notice of the sale shows the code, and `Code issued to` when it was made for another player.

**Download CSV** exports the same codes (with the email and full name) for the mail merge. The codes and the CSV contain player emails, only admins can open them.
