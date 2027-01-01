The queue of merged sessions (one player on one target) that wait for a review.

The list shows by default the `Unreviewed` entries with a verdict other than `OK`, the highest score first. Set the verdict and review status filters to see the others. Unreviewed entries with fewer commands than the sysconfig `audit_review_min_commands` are never listed here, they are on the merged sessions page. The entries of players whose account is suspended or deleted are not listed at all. `Start review` opens the first entry. The eye of a row opens that entry.

`Command contains`, above the grid: type a text and press `Search` or Enter to list only the entries with a command that holds it. It searches within the filters, so by default only the queue. The delete button in the header applies to what is listed. `Start review` does not use it.

On an entry:
1. `Human` (`h`), `Agent` (`a`) and `Inconclusive` (`i`) set the review status of the entry and of its sessions that are not deleted. `Human` and `Inconclusive` open the next entry
2. `Agent` opens the abuser entry, filled in. Saving it opens the next entry, `Next without an abuser entry` (`s`) goes on without one
3. `Skip` (`s`) opens the next entry and saves nothing. Skipped entries come back when you open the list
4. The grid lists the sessions of the entry, the deleted ones too, in light red. It is the one of the merged page, its links open in a new tab. Deleting the last session of the entry opens the next entry
5. The evidence is ordered by its points, the samples of the strongest are open, identical ones once with `(repeated X times)`. Behind a line, each command has its offset and its pid on the Commands tab. A repeated one lists them all when it is clicked. Without a pid no program was found for it, and `-` is for a session analyzed before they were saved. The commands and web requests behind the evidence are yellow on the `Commands`, `Session story`, `Session summary` and `Timeline` tabs, hover one to see its evidence. A paste line shows how many lines were pasted, when that is known. The paste lines are in one group, `pasting`, closed until it is clicked, with their lines and points added up. The two polish lines, `polished executed commands` and `polished typed commands`, are in one group, `polishing`, the same way, with their points added up. The two pacing lines, `command pacing` and `exec pacing`, are in one group, `pacing`, the same way, with their points added up. On this page a group goes where its line with the most points goes. Hover a percentage to see the numbers it comes from, older records do not always have them. Hover a time in the lists of the tabs to see its full date and time in UTC, older records do not always have it. The other tabs are the ones of the merged page
6. `Commands found in a writeup`, at the top, lists the commands that are also in an approved writeup of the target by another player, for a player with the headshot who did not activate the writeups. The author links to the profile and `View writeup` to the writeup

Without the headshot, the findings and treasures of the target that the player has not found yet are listed under the header.

The bundles recorded by an older sensor are listed in a warning above the buttons, each with what can be wrong in its result.

Nothing is saved when the sessions of the entry changed while you were looking at it.

An entry that a moderator has open is not offered as the next one to another for 10 minutes.

The delete button in the header of the action column deletes from the database all the merged sessions matching the filters. Their sessions are kept and `audit/import` merges them again. It is refused when the filters match all of them.
