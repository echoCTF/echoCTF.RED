# Promo commands

## Generate promo codes
Create the single use Stripe promotion codes of a promo campaign (Sales, Promo Campaigns). The first run creates the Stripe coupon of the campaign, then every player in the result of the saved query of the campaign gets one code, `<NAME>-<6 random characters>`, that can be used once. Players that already have a code are skipped, so it can be run again when the list changed or after a failure. Pass `1` for a dry run that only prints the players that would get a code.
The campaign page has the same as its **Generate codes** button. A campaign with more than 50 codes to create is left to the crontab command [`sales/generate-pending-promo`](Sales.md#generate-pending-promo-codes). See [Promotion campaigns](../Stripe.md#promotion-campaigns).

Usage: `./backend/yii promo/generate campaignId [dryRun]`
