# Community and groupings: how to test

Form fields that are not mentioned stay empty or at their default.

## Groupings and invites (no sales needed)

* [ ] Backend, Frontend, Groupings: check that the submenu has six pages.
* [ ] Create a test grouping next to `0` core, `1` cheat and `2` edu. It gets ID `3`. Use name `Test Group` and short name `test`; the later steps in this section call it `test`.
    1. Name: `Test Group`
    2. Short name: `test`
* [ ] Press its envelope button and copy the link from Grouping Invites.
* [ ] Open the link logged out, press `Register`, tick `I understand` and sign up. The new player is in the grouping.
    1. Username: `testnew`
    2. Email: `testnew@<your domain>`
    3. Password: `TestPass123`
* [ ] Open the same link as B and press `Join`. B is in the grouping.
* [ ] Grouping Invite Uses: two rows.
* [ ] Grouping Limits: create a limit of `2` for the grouping.
    1. Grouping: `3: test`
    2. Max players: `2`
* [ ] Open the envelope button link that `testnew` and B used, this time as C: it says `Test Group is full or expired, so you cannot join it.`
* [ ] Grouping Invites: create a single use link, use it once, open it again: it is refused.
    1. Delete the Grouping Limit first.
    2. Grouping: `Test Group`
    3. Single use: checked

## Community product

* [ ] Reset the db, then recreate players A and B, with A owning a team.
* [ ] Backend, Sales, Products: create `prod_community` with the metadata `{"own_grouping":"1","players":"3","cidr_group_filter":"1","email_group_filter":"1","username_group_filter":"1"}`
    1. ID: `prod_community`
    2. Active: checked
    3. Name: `echoCTF.RED Community`
    4. Shortcode: `community`
    5. Description: `Community test`
    6. Metadata: `{"own_grouping":"1","players":"3","cidr_group_filter":"1","email_group_filter":"1","username_group_filter":"1"}`
    7. Weight: `4`
    8. Html Options: `{"title":"Community","class":"green"}`
    9. Perks: `<li>Your own group</li>`
* [ ] Backend, Sales, Prices: create an active recurring price for it, ID `price_community`.
    1. ID: `price_community`
    2. Product ID: `prod_community`
    3. Active: checked
    4. Unit Amount: `4900`
    5. Recurring Interval: `month`
    6. Interval Count: `1`
* [ ] Backend, Sales, Subscriptions: create one for A with price `price_community`, `Active` checked.
    1. Player ID: A
    2. Subscription ID: `sub_vip`
    3. Price ID: `price_community`
    4. Active: checked
    5. Starting: `2026-12-24 00:00:00`
    6. Ending: `2027-01-24 00:00:00`
* [ ] Check: a new grouping is owned by A.
* [ ] Check: the grouping has a limit of 3.
* [ ] Check: A moved into the grouping.
* [ ] Check: A's team is deleted.
* [ ] Backend, Frontend, Groupings, Grouping Limits: edit A's grouping and save.
    1. Max players: `9`
* [ ] Backend, Sales, Subscriptions: edit the subscription of A and save.
    1. Ending: `2027-03-01 00:00:00`
* [ ] Backend, Frontend, Groupings, Grouping Limits: check that `Max players` for A's grouping is still `9`.
* [ ] Backend, Frontend, Groupings, Grouping Limits: edit A's grouping again and save.
    1. Max players: `3`

## Buyer page

* [ ] As A open `/subscriptions` and press `Configure`.
* [ ] Create three invite links. The button for a fourth is disabled (3 seats).
* [ ] Log in as B and open the first of A's three invite links.
* [ ] Press `Join`.
* [ ] Log in as A, open `/subscriptions` and press `Configure`.
* [ ] Check: B is in the member list.
* [ ] Press `Remove` next to B and confirm.
* [ ] Check: B is gone from the member list.
* [ ] Backend, Players, Players, check: B is in group `0`.
* [ ] Submit a name (3 to 32 letters) and a short name (3 to 8).
    1. Name: `Acme`
    2. Short name: `acme`
* [ ] Submit one filter of each type.
    1. IP address or range: `192.168.1.0/24`
    2. Email domain: `example.com`
    3. Username prefix: `acme`

## Approvals

* [ ] Backend home: the card shows 1 pending name and 3 pending filters.
* [ ] Groupings: reject the name. A gets a notification.
* [ ] Submit again as A and approve. The grouping shows the new name.
    1. Name: `Acme`
    2. Short name: `acme`
* [ ] Reject one filter: its row is gone and A gets a notification.
* [ ] Approve another: the row stays `approved`, a Grouping Filter exists and A gets a notification.

## End of subscription

* [ ] Set the subscription's end date two days back.
    1. Ending: `2026-12-22 00:00:00`
* [ ] Run `./backend/yii sales/expire-subscriptions`
* [ ] Check: the grouping, its limit, filters and invites are gone, and its players are in group `0`.

## Purchase warning (needs Stripe test keys)

* [ ] Set `stripe_publicApiKey` and `stripe_apiKey`.
    1. `./backend/yii sysconfig/set stripe_publicApiKey pk_test_...`
    2. `./backend/yii sysconfig/set stripe_apiKey sk_test_...`
* [ ] Add `"purchase_warning":"Test warning"` to the product metadata.
    1. Metadata: `{"own_grouping":"1","players":"3","cidr_group_filter":"1","email_group_filter":"1","username_group_filter":"1","purchase_warning":"Test warning"}`
* [ ] Open `/subscriptions` as a player without a subscription and press the price: the warning shows.
* [ ] Remove the key and press again: only the Stripe redirect message shows.
