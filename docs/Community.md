# Community: process and tables

A community group is a grouping, see [Groupings](Groupings.md).

## 1. Purchase

1. The buyer confirms the `purchase_warning` text, when the product has one, and pays on Stripe.
2. `grouping`: a row is added with the buyer as `player_id`, the `product_id` and the name "Group N".
3. `sysconfig`: the `academic_N` keys are written and `academic_grouping` is updated.
4. The buyer leaves their team (a team they own is deleted), and `player.academic` becomes N.
5. `grouping_limit`: a row is added with `max_players` from the product.

## 2. Renewal

1. Only the subscription expiry changes. Nothing changes in the group or its `grouping_limit`.

## 3. Name

1. The buyer submits: `grouping.pending_name` and `pending_short` are filled.
2. Admin approves: they move to `name`, `long` and `short`, `sysconfig` is updated and the buyer is notified: `Group name approved: <name> / <short name>`.
3. Admin rejects: the pending columns are cleared and the buyer is notified: `Group name rejected: <name> / <short name>`.

## 4. Filter

1. The buyer submits: a `pending` row in `grouping_filter_request`.
2. Admin approves: the row becomes `approved`, a `grouping_filter` row is created and the buyer is notified: `Group <filter> filter approved: <value>`.
3. Admin rejects: the row is deleted and the buyer is notified: `Group <filter> filter rejected: <value>`.

## 5. Invites

1. Create: a row in `grouping_invite` with a `token`. A buyer's link has `single_use` 1, a backend link 0. Unused links do not take seats, a buyer can have up to `max_players` of them.
2. Revoke: the row is deleted.
3. Join or signup: `grouping_invite.uses` goes up by one, a row is added in `grouping_invite_use` and `player.academic` becomes N.

### A new player

1. Opens the link and registers. The signup page names the group and asks them to confirm it.
2. They are placed in the group at signup and the signup filters are skipped.

### An already registered player

1. Opens the link. If not logged in, they log in and are taken back to the link.
2. They are told that joining makes them leave their current group, and confirm with `Join`.
3. `player.academic` becomes N and the team rule applies.
4. Nothing changes when they are already a member of the group or own a group.

A link that is used up or deleted is refused as not valid. A link of a full or expired group is refused with a message that says so.

## 6. Member removal

1. `player.academic` becomes 0 and the team rule applies.
2. The used invite row stays, and the seat is free again.

## 7. End of subscription or deletion of the owner

Stripe cancellation, cron expiry, admin delete of the subscription, or the owner is deleted (by an admin or by themselves).

1. `player.academic` and `team.academic` become 0 for the group.
2. The group's rows are deleted from `grouping`, `grouping_invite`, `grouping_invite_use`, `grouping_filter_request`, `grouping_filter`, `grouping_limit`, `news` and `sysconfig`.
3. `academic_grouping` is updated.

The subscription of a deleted owner is canceled in Stripe at the end of the paid period, and does not create the group again. A suspended owner keeps the group until the subscription ends.

A subscription that only turns inactive (unpaid) keeps the group until the cron expires it.

## Team rule

A player who changes group is removed from their team. If the player owns the team, the team is deleted.
