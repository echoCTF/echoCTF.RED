# Groupings

A grouping splits the players of an event into separate categories, for example schools, government and professionals. It does not need the sales or subscription modules.

## What players see

With groupings enabled, players only see their own grouping in:

1. The leaderboards.
2. The team list. They can only join teams of their grouping.
3. The activity of a target and the solvers of a challenge.
4. The claims counter of the dashboard.
5. News entries that are limited to a grouping.

## Creating groupings

Backend, Frontend, Groupings, Groupings.

1. The first grouping gets ID `0`. It is the public group, where players go when nothing else applies. It cannot be deleted. The grouping of a [Community](Community.md) purchase never gets `0`, it starts from `1`.
2. Each grouping has a name, long name, short name and icon.
3. The `academic_*` sysconfig keys are written from this list, see [Sysconfig Keys](Sysconfig-Keys.md). Having groupings in the list enables them.
4. `Import from sysconfig` adds the groupings of existing `academic_N` keys.

Deleting a grouping moves its players and teams to group `0` and deletes its filters, limit, news, invites and filter requests.

## Placing players in a grouping

There are three ways.

### Signup filters

Frontend, Groupings, Grouping Filters. They are on unless the key is `0`:

```sh
./backend/yii sysconfig/set signup_GroupingFilterValidator 1
```

A filter has one of these types:

1. `CIDR`: an IPv4 address or network, matched against the address of the player, for example `192.168.1.0/24`.
2. `EMAIL`: a regular expression with delimiters, matched against the email, for example `/@example\.edu$/i`.
3. `USERNAME`: a regular expression with delimiters, matched against the username, for example `/^edu_/i`.

The matching filter with the lowest priority wins. Filters of community groupings are checked after all the others. A player that matches no filter goes to group `0`.

When the matching grouping is full or its limit has ended, the signup page warns a player whose IP matches that they will not join it. For the other filter types the player is told after signing up.

Players are told which grouping matched and asked to confirm it, unless this key is `0`:

```sh
./backend/yii sysconfig/set signup_GroupingNotice 1
```

The `Execute` button of a filter moves existing players that match it. Players that change grouping leave their team.

### Invite links

Frontend, Groupings, Grouping Invites. The envelope button of a grouping creates a link that any number of players can use. `Create Grouping Invite` can also create a single use link.

1. A new player that signs up through the link is told which grouping they will join and has to confirm it. The signup filters are skipped.
2. An existing player confirms and is moved. They are removed from their team, and a team they own is deleted.
3. A link is refused, with a message that says so, when the grouping is full or its limit has ended.
4. Deleting an invite stops the link.

Frontend, Groupings, Grouping Invite Uses lists who joined through each link.

The trash button in the header of the Groupings, Grouping Invites, Grouping Invite Uses and Grouping Filter Requests grids deletes the currently filtered records. It is refused when the filter matches all records. Group `0` is never deleted.

### Player form

An admin can set the grouping of a player in the player form. The player is removed from their team. If they own it, the team moves with them and the other members are removed.

## Limits

Frontend, Groupings, Grouping Limits. A limit caps the players of a grouping. A grouping without a limit has none. Each limit can:

1. Refuse the signup (`Strict`) or place the player in group `0`.
2. Show its own message to the player.
3. End on a date. After it no new players get into the grouping by filters or invite links. The grouping and its members stay.
4. Send notices by email and Discord when the grouping reaches 90% and 100%.

The help button of the page describes every field.

## Other places

1. Content, News: an entry can be limited to one grouping.
2. Activity, Player Score and Team Score: export of a single grouping.

## Disabling

```sh
./backend/yii sysconfig/set academic_grouping 0
```

Saving a grouping enables them again.
