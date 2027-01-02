The queue of merged sessions (one player on one target) that wait for a review.

The list shows by default the `Unreviewed` entries with a verdict other than `OK`, the highest score first. Set the verdict and review status filters to see the others. Unreviewed entries with fewer commands than the sysconfig `audit_review_min_commands` are never listed here, they are on the merged sessions page. The entries of players whose account is suspended or deleted are not listed at all. `Start review` opens the first entry. The eye of a row opens that entry.

`Command contains`, above the grid: type a text and press `Search` or Enter to list only the entries with a command that holds it. It searches within the filters, so by default only the queue. The delete button in the header applies to what is listed. `Start review` does not use it.

An entry opens on the merged page, its help has the controls. Opened from here, `Human`, `Inconclusive`, `Skip` and a saved abuser entry open the next entry. Skipped entries come back when you open the list.

The delete button in the header of the action column deletes from the database all the merged sessions matching the filters. Their sessions are kept and `audit/import` merges them again. It is refused when the filters match all of them.
