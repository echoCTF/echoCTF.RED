The details of one promo campaign.

## Fields

* `Name (code prefix)`: the prefix of the codes
* `Players`: the saved query that lists the players
* `Percent off`: the discount of the first charge
* `Stripe products`: the Stripe products the coupon applies to, `All products` when no product and no price is chosen. A chosen price without products shows its product
* `Minimum price`: the price whose amount is the minimum amount of the codes, `No minimum` when empty
* `Codes expire at`: when the codes end (UTC), `Never` when empty
* `Stripe coupon`: the coupon created in Stripe by the first generate, `Not generated yet` before that
* `Generation`: `Not generated yet`, `Queued for the cron since ...` while the cron has to create the codes, or `Done`
* `Codes`: the codes generated so far
* `Redeemed`: the codes that were used, with the redeem rate
* `Used by another player`: the redeemed codes where the player that paid is not the player the code was made for

## Buttons

1. **Update**: edit the campaign. After the codes were generated only the `Players` query can change.
2. **Generate codes**: creates the Stripe coupon (the first time) and one single use code for each player of the saved query that has none yet. It asks for confirmation.
   1. It first counts the players that have no code. Nothing to create: it says so.
   2. Up to 50 codes: they are created in the request and the page shows the number of codes created, the players that already had a code, the players not found on the platform and the failures (the first lines of the failures are listed).
   3. More than 50: every code is a call to Stripe and a request that creates hundreds of them could hit the execution time limit of the server, so the campaign is queued. `Generation` shows `Queued for the cron since ...` and the cron `sales/generate-pending-promo` (every 5 minutes) creates the codes. Watch the `Codes` count or open **Codes**.
   4. Press it again after a failure or when the list changed, players that have a code are skipped. A campaign with failures stays queued for the cron until none fail.
   5. The same can be run from the console with `./backend/yii promo/generate <id> [dryRun]`, where `dryRun` `1` only prints the players that would get a code.
3. **Codes**: the list of the codes and who used them.
4. **Download CSV**: `email`, `username`, `fullname`, `code`, `redeemed_at`, `redeemed_by` of every code, for the mail merge. The file is named `promo-<name>-<date>.csv`. Values that start with `=`, `+`, `-` or `@` get a leading `'` so a spreadsheet does not run them as a formula.
5. **Delete**: only possible while the Stripe coupon does not exist and there are no codes.

The saved query must return a `player_id` column or a `username` column. `player_id` is preferred because a player can change the username, it is used when both are returned. A player that is not found on the platform is reported as not found and skipped.
