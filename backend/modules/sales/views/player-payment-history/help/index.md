Payments and refunds of the players, imported from Stripe.

The listing displays the following fields:
* `ID`: The unique ID of the entry
* `Payment ID`: The Stripe payment, links to the payment on the Stripe dashboard
* `Username`: The player the payment belongs to
* `Amount`: The amount paid, refunds are negative
* `Card Fingerprint`: The Stripe identifier of the card. The same card has the same fingerprint on every account that pays with it. Empty for payments recorded before it was stored and for payments imported from Stripe with `./backend/yii sales/stripe-import-payments`
* `Created At`: When the payment was recorded

Players paying with the same card are listed under **Shared Payments**.
