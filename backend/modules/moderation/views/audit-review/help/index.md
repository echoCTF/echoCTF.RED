The queue of merged sessions (one player on one target) that wait for a review.

The list shows by default the `Unreviewed` entries with a verdict other than `OK`, the ones with a headshot first, then by score. Set the verdict and review status filters to see the others. Unreviewed entries with fewer commands than the sysconfig `audit_review_min_commands` are never listed here, they are on the merged sessions page. `Start review` opens the first entry. The eye of a row opens that entry.

On an entry:
1. `Human` (`h`), `Agent` (`a`) and `Inconclusive` (`i`) set the review status of the entry and of its sessions that are not deleted. `Human` and `Inconclusive` open the next entry
2. `Agent` opens the abuser entry, filled in. Saving it opens the next entry, `Next without an abuser entry` (`s`) goes on without one
3. `Skip` (`s`) opens the next entry and saves nothing. Skipped entries come back when you open the list
4. The evidence is ordered by its points, the samples of the strongest are open, identical ones once with `(repeated X times)`. A paste line shows how many commands were pasted, when that is known. Hover a percentage to see the numbers it comes from, older records do not always have them. The other tabs are the ones of the merged page

Nothing is saved when the sessions of the entry changed while you were looking at it.

An entry that a moderator has open is not offered as the next one to another for 10 minutes.

The delete button in the header of the action column deletes from the database all the merged sessions matching the filters. Their sessions are kept and `audit/import` merges them again. It is refused when the filters match all of them.
