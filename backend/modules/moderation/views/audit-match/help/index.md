The queue of matches: what the sessions of more than one bundle show together. `audit/compare` (a daily cron job) finds them. A match has its own review status, apart from the one of its sessions, so a match found after you reviewed a player is still new.

The list shows the `Unreviewed` matches by default, the last changed first. Set the review status filter to see the others. A match with a player whose account is suspended or deleted is not listed. The eye of a row opens the match.

1. `Similar players`: two players on one target whose sessions look alike
2. `Parallel work`: one player working in several sessions at once

On a match:
1. `Confirm` (`c`) saves it as confirmed and opens the abuser entry, filled in. Choose the player, saving it opens the next match, `Next without an abuser entry` (`s`) goes on without one
2. `Dismiss` (`d`) saves it as dismissed and opens the next match
3. `Skip` (`s`) opens the next match and saves nothing. Skipped matches come back when you open the list

Nothing is saved when the match changed while you were looking at it.

A reviewed match goes back to `Unreviewed` when it gets a new bundle. An unreviewed match that is no longer found is removed, a reviewed one is kept.

The delete button in the header of the action column deletes from the database all the matches of the filters. A match that is still found comes back at the next `audit/compare`. It is refused when the filters match all of them.
