Promo campaigns give every player of one mailing (an email, a News item) a promotion code of their own. A sale made with a code tells you which player the code was made for, which mailing it belonged to and whether the code was passed on to someone else.

## The whole process

1. **Pick the players.** The players of a campaign are the rows of a saved query of the group `Player email lists` (Sales, Saved Queries). `P1` is the first send: active players of group 0 or 2 with at least 10 headshots, the last one in the last 2 years, without an active subscription. `P2` is the same without the subscription condition. The query must return a `player_id` column (preferred, a player cannot change it) or a `username` column, every other column is ignored. `P1` and `P2` return both.
2. **Create the campaign.** Press **Create Promo Campaign** and fill in the form, see the help of that page for every field. Nothing is sent to Stripe yet.
3. **Generate the codes.** Open the campaign and press **Generate codes**, or on the backend server run `./backend/yii promo/generate <id>` (add `1` for a dry run that only lists the players that would get a code).
   * Every code is a call to Stripe, so a request that creates hundreds of codes could hit the execution time limit of the web server. The button creates up to 50 codes in the request. When more are to be created it queues the campaign, the page shows `Queued for the cron since ...`, and the cron `./backend/yii sales/generate-pending-promo` (every 5 minutes, installed by the playbook `ansible/runonce/mui.yml`) creates the codes. The campaign leaves the queue when none failed, a campaign with failures stays queued and the next run tries the players that still have no code.
   * One run at a time works on a campaign, so the button and the cron cannot create two codes for a player.
   1. The first run creates the Stripe coupon of the campaign. From then on the name, percent off, products and end date are locked.
   2. The saved query is run and each distinct `player_id` (or `username` when there is no `player_id`) is looked up on the platform.
   3. Each player without a code of this campaign gets one single use Stripe promotion code, `NAME-XXXXXX` (the name, a dash and 6 random characters, without `0 O 1 I`), stored in `promo_code`.
   4. When Stripe already has a code with the same text a new random code is tried, up to 5 times.
   5. A player that fails (a Stripe error) is reported and skipped, the others go on.
   6. The command prints, and the page shows, the number of codes created, the players that already had one, the players that were not found on the platform and the failures.
   7. Run it again when the list changed or after a failure. Players that already have a code are skipped, so nobody gets two codes.
4. **Send the mailing.** Press **Download CSV** on the page of the campaign and use it for the mail merge: `email`, `username`, `fullname`, `code`, `redeemed_at`, `redeemed_by`, one code for each player. Send each player only their own code.
5. **Players pay.** The player enters the code in the Stripe checkout (promotion codes are enabled for both one-off purchases and subscriptions). The discount applies to the first charge only (`once`) and the code can be used once.
6. **The platform records the use.** The Stripe webhook marks the code redeemed (`redeemed_at`), stores the Stripe object that used it and the player that paid. For this the Stripe webhook endpoint must have `checkout.session.completed` and `customer.subscription.created` enabled. Only the first use of a code is recorded.
7. **Read the result.** This page lists every campaign with its codes, the redeemed ones, the number used by another player and the redeem rate. The Discord sales notice of the sale shows `Promo code`, and a line `Code issued to` when the code was made for another player than the one that paid.

## The list

* `Codes`: the codes generated for the campaign
* `Redeemed`: the codes that were used
* `Used by another player`: the redeemed codes where the player that paid is not the player the code was made for
* `Rate`: redeemed divided by codes
* `View` opens the campaign, `Update` edits it

## Rules

* A campaign cannot be deleted once its coupon exists in Stripe or it has codes, the codes stay valid in Stripe until they expire and the redemptions are the record of the mailing.
* A code is single use but it is not tied to a Stripe customer, so whoever enters it first gets the discount. This is why the player that paid is stored and compared with the player the code was made for.
* Only admins can open the codes, the CSV, create, edit or generate. The CSV and the codes contain player emails.
* The coupon is named `echoCTF <NAME>` in Stripe and the codes can be seen under the coupon (Stripe, Product catalog, Coupons), with `Times redeemed`.
