Create or edit a promo campaign. Saving does not contact Stripe, the coupon and the codes are created when the codes are generated.

## Fields

1. **Name (code prefix)**: the prefix of the codes, 2 to 24 uppercase letters, digits or dashes, unique (for example `JUN-EMAIL-A`). A code is the name, a dash and 6 random characters, so `JUN-EMAIL-A-K7Q2XM`. Use one campaign for each mailing or News item, so the name tells where a sale came from. The coupon is named `echoCTF <name>` in Stripe.
2. **Players**: the saved query that lists the players, only the queries of the group `Player email lists` are offered. It must return a `player_id` column (preferred, the id never changes) or a `username` column. A query with the placeholders `:start` and `:end` runs with its default range. New queries are added under Sales, Saved Queries.
3. **Percent off**: the discount, from 0.01 to 100. It applies to the first charge only (`once`), also for a subscription.
4. **Stripe products**: optional, a multiple selection of the active products of the platform (the Products of the Sales module, imported from Stripe), shown as the product name and its Stripe id. Hold Ctrl (Cmd on a Mac) to select several. The coupon then applies only to the selected products, on any of their prices (1, 6 or 12 months). A product that is not active cannot be chosen, a product that is already saved stays in the list.
5. **Minimum price**: optional, one of the active prices of the platform, shown as the product name, the amount and the interval. The amount of the price becomes the minimum cost of every code in Stripe, so a code cannot be used on a cheaper price, for example the 6 month price keeps the codes off the monthly price of the same product. Prices with the same amount or more, for example the annual price, still accept the code. When no product is selected the codes apply only to the product of the chosen price. When products are selected the price must belong to one of them.

The three ways to set a campaign:

1. Choose no product and no price: the codes apply to every product and price.
2. Choose product(s) only: the codes apply to those products on any price, whatever the duration.
3. Choose a price: the codes apply to the product of that price (or to the selected products) and cost at least the amount of the price.

6. **Codes expire at**: optional, UTC, in the form `2027-06-30 23:59:59`. After it the codes and the coupon can no longer be redeemed. Empty means no end date.

## After the codes were generated

The Stripe coupon and the codes cannot be changed, so **Name (code prefix)**, **Percent off**, **Stripe products**, **Minimum price** and **Codes expire at** are locked. Only **Players** can change, for example to add a late group of players, then generate again: players that already have a code are skipped.

To change a locked field create a new campaign.
