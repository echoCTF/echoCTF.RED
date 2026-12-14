What the players do on the subscriptions page, to follow how many of them move from viewing it to starting a checkout.

The listing displays the following fields:
* `ID`: The unique ID of the entry
* `Username`: The player
* `Type`: What happened
  * `Page view`: The player opened the subscriptions page
  * `Impression`: A price was shown to the player, one entry per price shown on every page view
  * `Checkout start`: The player picked a price and the Stripe checkout was created
* `Price ID`: The Stripe price of an impression or a checkout start. Empty for page views
* `Created At`: When it happened

**Truncate** empties the table.
