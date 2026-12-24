# echoCTF Stripe support

## Preparing Stripe

We assume you have a stripe account already configured for your business.

### 1. Create products

- Go to Products -> Create <https://dashboard.stripe.com/test/products/create>
- Fill in the following details
  - Name / Description
  - Additional Options -> Add metadata
    - `network_ids`: Coma seperated list of network IDs that this subscription will provide access to. Also works on stand-alone perks with `days` on the price, access is given on purchase and removed when the perk expires (only networks the player didn't already have are removed)
    - `badge_id`: ID of the badge to assign to user
    - `spins`: Number of spins the user will get
    - `max_target_instances`: Number of extra concurrent private target instances (each for a different target) the subscriber gets. Added to the player value when the subscription starts and taken back when it ends. Also works on stand-alone perks with `days` on the price, added on purchase and taken back when `sales/expired-player-products` removes the expired perk
    - `shortcode`: Network shortcode
    - `weight`: users by ordering
    - `perks`: raw html of the perks the subscription provides
    - `vpn_ip_limit`: Number of players that can be connected to the VPN from the same IP address while the owner of this subscription is connected. Only used when the `vpn_ip_limit` sysconfig key is enabled, the highest value of all the players connected from an IP applies to all of them. Also applies to stand-alone perks while they are active, which requires `days` on the price
    - `players`: (optional) Number of players a license allows (for example the students of an institution or the members of a team). Marks the product as a license, so it can be picked in Frontend -> Groupings -> Grouping Limits, where it fills the player limit of a grouping
    - `api_bearer_enable`: 0/1 Wheather the subscription includes enables API access to the frontend for the players
    - `standalone_perk`: (optional) 0/1 if this is a stand-alone perk (non-recurring)
    - `contact_only`: (optional) 0/1 the product has no prices and shows a **Contact us** button instead, which opens the player's email client addressed to the `sales_email` sysconfig key. The button is hidden when `sales_email` is empty
    - `days`: If this is a stand-alone product but needs to stay active for a number of days (non-recurring) The duration is handled by the platform and not Stripe. Also fills the end date of a limit in Frontend -> Groupings -> Grouping Limits and of an entry in the VPN IP Whitelist form, counted from the day it is created.
    - `htmlOptions`: jsonEncoded Options to be used by the UI
      - `title`: title to show on frontend
      - `class`: css classes to add to the product card
- Create prices for the products
- Choose if the payment will bn reccuring (eg. subscription based) or flat rate
- Recurring prices billed every few intervals (eg. every 6 months) show the count on the frontend button (eg. `€245/6 months`), one-off prices with `days` show the duration (eg. `€79/5 days`)
- Optionally add metadata for non recurring one-time payments
  - `days`: number of days this will be active
  - `perk`: 0/1 if this is a perk
  - `spins`: 0 reset, any other number increase player daily limit by number
  - `notification_body`: Notification details to be send to the user (overloads product details if present)
  - `notification_title`: Notification details to be send to the user (overloads product details if present)
  - `notification_type`: Notification details to be send to the user (overloads product details if present)
  - `machines`: Number of machines this involves
  - `own_grouping`: `1` gives the subscriber a group of their own (Community), deleted when the subscription ends, see [Community](Community.md)
  - `players`: Seats of that group, the subscriber included. Set when the group is created
  - `cidr_group_filter`, `email_group_filter`, `username_group_filter`: `1` lets the subscriber ask for a filter of that type
  - `purchase_warning`: Text to confirm before the checkout of the product (subscriptions and perks, max 500 characters)
  - `portal_configuration`: ID (`bpc_...`) of the customer portal configuration used for subscribers of this product

### 2. Configure customer portal

- Go to Settings -> Customer portal <https://dashboard.stripe.com/test/settings/billing/portal>
- Set the following options:
  - Allow customers to view their invoice history
  - Allow customer to update the following billing information
    - Email, Billing Address, Tax ID
  - Allow customers to update their payment methods
  - Allow customers to switch to a different pricing plan
  - Allow customers to update subscription quantities
  - Prorate subscription updates: Issue invoice immediately
  - Products: add existing products and add restrictions to _Limit quantity to 1_
  - Allow customers to cancel subscriptions and enable **Cancellation reason**, then pick the reasons your players can choose from (see [Cancellation reasons](#cancellation-reasons))
  - Business Information details

Products with `own_grouping` do not allow switching to another product:

1. Do not add them to the **Products** of the default portal configuration.
2. Create a portal configuration for each of them with `./backend/yii sales/create-portal <product_id>`, and set the printed ID in its `portal_configuration` metadata.

### 3. Configure automatic emails on purchases

![Stripe Settings=>Emails](assets/stripe-settings-emails.png)

- Go to <https://dashboard.stripe.com/settings/emails>
- Set the following details on **Customer emails**:
  - Email customers about… enable
    - Successful payments
    - Refunds

## Export products

To save the active products and prices of Stripe as a JSON catalog (the format of `docs/stripe-catalog.example.json`, read by `sales/push-products`) run `./backend/yii sales/export-products catalog.json`, without the file name the catalog is printed to the standard output. See [Sales commands](console-commands/Sales.md#export-products-from-stripe).

## Cancellation reasons

Stripe only asks for a reason when a player cancels through the Stripe customer portal, so the reasons come from the portal settings.

1. Go to Settings -> Customer portal <https://dashboard.stripe.com/settings/billing/portal>
2. Under the cancel subscription option, make sure **Cancellation reason** is enabled and select the reasons the players will see
3. Players cancel with the **Cancel subscription** button of the subscriptions page, which sends them straight to the cancellation page of the Stripe portal (`cancel-subscription` creates a portal session with `flow_data[type]=subscription_cancel`), or through the **Stripe Portal** link. When the cancellation takes effect, immediately or at the end of the period, is set in the portal settings
4. Stripe sends the reason in the `cancellation_details` of the subscription. The webhook stores it in the `subscription_cancellation` table, one row per subscription, and the backend lists it under Sales -> Subscription Cancellations
5. To fill the table with the cancellations that Stripe already has run `./backend/yii sales/pull-cancellations`, subscriptions canceled before reasons were enabled have no feedback to pull

## Backed Sales Module

The backend provides visibility to the Stripe data through the sales module. The details provided are

1. Customers
2. Subscriptions
3. Products
4. Prices
5. Product Networks
6. Webhook
7. Subscription Cancellations (the reason, feedback and comment players gave when canceling)

### VIP subscriptions (`sub_vip`)

A `sub_vip` subscription is granted manually and is not backed by Stripe.

1. Create it from the backend at `/sales/player-subscription/create` with Subscription ID `sub_vip` and a Price ID of `price_vip`
2. It is skipped by the Stripe compare and sync (`StripeCompare()`, `StripeSync()`)
3. `sales/expire-subscriptions` expires it as soon as its `ending` passes, other subscriptions get the 24 hour grace period
4. A player connected to the VPN at expiry is queued for a VPN disconnect
5. The sales dashboard counts it separately as VIP

Keep in mind that any potential network access that you want this subscription to provide must be created manually through the backend.

### Testing

1. Enable testing mode on your stripe dashboard and copy the details
2. Install Stripe Shell (<https://github.com/stripe/stripe-cli/releases/latest>)
3. Set your testing keys
   - `stripe_publicApiKey`: `pk_test_STRIPE_PUBLIC_KEY`
   - `stripe_apiKey`: `sk_test_STRIPE_DEV_API_KEY`
   - `stripe_webhookSecret`: `whsec_STRIPE_DEV_SECRET`
4. Login using stripe `stripe login --api-key sk_test_STRIPE_DEV_API_KEY`
5. Listen for event and forward to your local webhooks url `stripe listen --forward-to localhost:8082/subscription/secreturl/webhook`

## Frontend Subscriptions Module

For the frontend the subscriptions module handles the Stripe related operations.
Currently the following webhook types are used

- `customer.subscription.updated`
- `customer.deleted`
- `customer.created`
- `customer.subscription.deleted`
- _`invoice.payment_failed`_ currently disabled
- _`checkout.session.completed`_ currently disabled
- _`invoice.paid`_ currently disabled

`customer.subscription.updated` and `customer.subscription.deleted` also store the cancellation reason, feedback and comment of the subscription (see [Cancellation reasons](#cancellation-reasons)).

### Discord notices

When the `sales_discord_webhook` sysconfig key is set (Settings, Configure, Sales Discord Webhook) the webhook also posts the interesting events to that Discord channel, nothing is posted when the key is empty. Enable these events on the Stripe webhook endpoint to receive them:

- `customer.subscription.created`: a new subscription (only when it is active)
- `checkout.session.completed`: a paid one-off purchase
- `charge.refunded`: a refund or a partial refund
- `charge.dispute.created`: a dispute was opened, with the date to respond by
- `charge.dispute.closed`: a dispute was closed, won or lost
- `customer.subscription.deleted`: a canceled subscription, with the reason
- `invoice.payment_failed`: a failed payment

The message has the product, the amount, the platform username of the player and the Stripe id, never the email. A new subscription or a one-off purchase made with a Stripe promotion code also shows the code, so a code made for one email or News item tells which message led to the sale. Each event is posted once, also when Stripe sends it again or it is replayed. An event that the webhook could not apply, for example a customer that is not on the platform, is posted too with a last line `Webhook error: ` and the reason. The post is made after the response was sent to Stripe, so Stripe does not wait for Discord (PHP-FPM, `fastcgi_finish_request()`). From the console (`webhook/replay`) it is posted at once. A failure to post does not change the answer of the webhook, it is logged.

Events that the webhook missed or failed to apply can be replayed with `./frontend/yii webhook/replay`, see [Frontend Webhook command](console-commands/Frontend_Webhook.md).

### Promotion campaigns

Sales, Promo Campaigns gives each player of a mailing a Stripe promotion code of their own that can be used once, so a sale tells which player and which message it came from.

1. Create the campaign: a name (the prefix of the codes), the saved query of the group `Player email lists` that lists the players (it must return a `player_id` column, or a `username` column when there is no `player_id`, because a player can change the username and the id never changes. P1 and P2 return both), the percent off, optionally the Stripe products, a minimum price and an end date. Nothing chosen applies the codes everywhere, products chosen apply them to those products on any price, and a minimum price (alone it limits the codes to the product of that price) is the least a purchase must cost to use the codes, for example the 6 month price keeps the codes off the monthly price of the same product (the annual price, which costs more, still accepts them).
2. Press **Generate codes** on the campaign page. Up to 50 codes are created at once, a larger campaign is queued and the cron `sales/generate-pending-promo` creates the codes within 5 minutes. Or run `./backend/yii promo/generate <id>` on the backend server, see [Promo commands](console-commands/Promo.md). The coupon and the codes are created in Stripe and stored in `promo_code`.
3. Download the CSV of the campaign (email, username, full name, code, when it was used and who used it) for the mail merge.
4. The Stripe webhook marks a code as redeemed when a paid checkout session or a new active subscription carries it (`checkout.session.completed` and `customer.subscription.created` must be enabled on the endpoint). The campaign page shows the codes, the redeemed ones and the rate. The player that paid is stored with the code, so a code that was used by another player than the one it was generated for is shown on the Codes page, counted as `Used by another player` and named in the Discord notice (`Code issued to`).

After the codes were generated the name, percent off, products, minimum price and end date cannot change and the campaign cannot be deleted. The discount applies to the first charge only.

### VIP subscriptions (`sub_vip`)

1. The update and customer portal card is not shown for a `sub_vip` subscription
2. When the player cancels it, the subscription record is deleted directly without calling Stripe

### Testing:

- Go to ngrok URL
- Login with your credentials
- Go to networks
- Click on subscribe
- Pick a subscription
- Provide the following credit card details
  - CC number 4242 4242 4242 4242
  - expiration: Any date in the future
  - CC verification code: any number

You are now redirected to the echoCTF site with a button about your billing details. Clicking that takes you to stripe and from there back to your profile.

Your profile now also has a button that redirects you to your stripe customer
portal where you can download invoices or upgrade/downgrade or cancel your
existing subscriptions.
