# Sales commands
Commands related to the paying features of the platform.

## ExpireSubscriptions
Find subscriptions that ended more than 24 hours ago (`interval` argument, in minutes) and cause expirations.
`sub_vip` subscriptions have no grace period and expire as soon as their `ending` passes.
Players connected to the VPN when their subscription expires are queued for a VPN disconnect (processed by `vpn/process-disconnect-queue`).

Usage: `./backend/yii sales/expire-subscriptions`

## ImportStripe
Import Stripe details (subscriptions, customers, products, payments & refunds).

Usage: `./backend/yii sales/import-stripe`

## StripeImportProducts
Import Stripe products and their prices.

Usage: `./backend/yii sales/stripe-import-products`

## Delete Inactive
Delete inactive subscriptions

Usage: `./backend/yii sales/delete-inactive`

## Process Expired Player Products
Process expired player products

Usage: `./backend/yii sales/expired-player-products`

## Import payments from Stripe
Import all payments from Stripe. Payments that are already recorded are not imported again, the ones without a card fingerprint get it from Stripe (one extra Stripe request per payment), which fills in the fingerprint of past payments for the Shared Payments page.

Usage: `./backend/yii sales/stripe-import-payments`

## Import refunds from Stripe
Import all refumds from Stripe associated with an existing payment.

Usage: `./backend/yii sales/stripe-import-refunds`

## Pull cancellations from Stripe
Pull the cancellation reason, feedback and comment of the subscriptions Stripe already has (canceled ones and the ones set to cancel at the end of the period) into the `subscription_cancellation` table.
A subscription has one row, so running it again only refreshes the rows. Pass `1` for a dry run that only prints what would be stored.
Reasons are only available for cancellations made through the Stripe customer portal with **Cancellation reason** enabled, see [Stripe](../Stripe.md#cancellation-reasons).

Usage: `./backend/yii sales/pull-cancellations [dryRun]`
