What the players do on the subscriptions page, to follow how many of them move from viewing it to starting a checkout.

The listing displays the following fields:
* `ID`: The unique ID of the entry
* `Username`: The player
* `Type`: What happened
  * `Page view`: The player opened the subscriptions page
  * `Checkout start`: The player picked a price and the Stripe checkout was created
* `Price ID`: The Stripe price of a checkout start. Empty for page views
* `Product`: The product of the price. Empty for page views. Filters by part of the name
* `Cost`: The cost of the price. Empty for page views. The filter takes a number in currency units, for example `5` or `5.50`, optionally after `<`, `>`, `<=`, `>=`, `<>` or `=`. The currency of the price is not taken into account
* `Created At`: When it happened. The filter accepts the operators `<`, `>`, `<=`, `>=`, `<>` and `=` in front of the value, for example `>2026-12-01`. Without an operator it matches part of the date, for example `2026-12`

The trash icon in the action column header deletes the currently filtered entries. It refuses when the filter matches all of them.

**Truncate** empties the table.
