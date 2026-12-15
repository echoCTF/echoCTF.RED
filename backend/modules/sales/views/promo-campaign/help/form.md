Create or edit a promo campaign. Saving does not contact Stripe, the coupon and the codes are created when the codes are generated.

## Fields

1. **Name (code prefix)**: the prefix of the codes, 2 to 24 uppercase letters, digits or dashes, unique (for example `JUN-EMAIL-A`). A code is the name, a dash and 6 random characters, so `JUN-EMAIL-A-K7Q2XM`. Use one campaign for each mailing or News item, so the name tells where a sale came from. The coupon is named `echoCTF <name>` in Stripe.
2. **Players**: the saved query that lists the players, only the queries of the group `Player email lists` are offered. It must return a `player_id` column (preferred, the id never changes) or a `username` column. New queries are added under Sales, Saved Queries.
3. **Percent off**: the discount, from 0.01 to 100. It applies to the first charge only (`once`), also for a subscription.
4. **Stripe products**: optional, a multiple selection of the active products of the platform (the Products of the Sales module, imported from Stripe), shown as the product name and its Stripe id. Hold Ctrl (Cmd on a Mac) to select several. The coupon then applies only to the selected products. Select none for every product. A product that is not active cannot be chosen, a product that is already saved stays in the list.
5. **Codes expire at**: optional, UTC, in the form `2027-06-30 23:59:59`. After it the codes and the coupon can no longer be redeemed. Empty means no end date.

## After the codes were generated

The Stripe coupon and the codes cannot be changed, so **Name (code prefix)**, **Percent off**, **Stripe products** and **Codes expire at** are locked. Only **Players** can change, for example to add a late group of players, then generate again: players that already have a code are skipped.

To change a locked field create a new campaign.
