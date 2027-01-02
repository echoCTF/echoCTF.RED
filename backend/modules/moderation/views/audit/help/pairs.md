The sessions of one player on one target, merged and analyzed as one.

When a target is restarted it is destroyed and created again, so one attempt of a player is cut into several bundles, and each one alone may have too few commands to be judged. `audit/import` finds the sessions of the same player and target, whatever the time between them, and analyzes them together. Every active player and target with a session is listed, also with one. Sessions set as deleted are not merged, a pair with only deleted sessions has the review status `Deleted`.

By default only the pairs with the review status `Unreviewed` and a verdict other than `OK` (`Not OK`) are listed, the highest score first. Set the verdict and review status filters to see the others, deleted ones included. The pairs of players whose account is suspended or deleted are not listed, whatever the filters, until the account is active again. When `audit/import` imports a new session of a pair, the pair goes back to `Unreviewed`, if that session on its own has a verdict other than `OK` and at least the minimum number of commands (sysconfig `audit_review_min_commands`).

`Start review` opens the first pair of the review queue: the pairs listed by default, without the ones with fewer commands than `audit_review_min_commands`. `Human`, `Inconclusive`, `Skip` and a saved abuser entry open the next one. Skipped pairs come back when you open this list. `Start review` does not use the filters.

`Command contains`, above the grid: type a text and press `Search` or Enter to list only the pairs with a command that holds it. It works together with the filters, and the buttons in the header of the action column apply to what is listed.

Columns:
1. `Id`: the id of the pair
2. `Player` and `Target`
3. `Score` and `Verdict`: the analyzer on all the sessions together. Hover the score to see how many different types of evidence make it
4. `Evidence Types`: the types of evidence that make the score
5. `Bundles`: the number of sessions merged
6. `Lifetime`: the total seconds of all the sessions of the pair, the deleted ones too, the duration on hover
7. `Review Status`: what a moderator decided about the pair
8. `Started At` and `Ended At`: the first start and the last end of the sessions
9. `Analyzed At`: when the pair was merged

Row buttons:
1. the merged page of the pair
2. the sessions of the pair in the Audit Sessions list
3. set the review status of the pair and of its sessions
4. set the verdict of the pair and of its sessions
5. delete the pair from the database. `audit/import` merges it again when it has a session that is not deleted
6. delete the pair and all its sessions from the database, the deleted ones too. The bundles are added to the Purged Audit Sessions and the bundle files are kept

The buttons in the header of the action column apply to all the pairs matching the filters, not only to the page you see, and ask for a confirmation:
1. set the review status of the pairs and of their sessions. `Deleted` sets the sessions as deleted
2. set the verdict of the pairs and of their sessions
3. delete from the database: removes the pairs only. `audit/import` merges a pair again when it has a session that is not deleted
4. delete from the database including sessions: removes the pairs and all their sessions, the deleted ones too, and adds the bundles to the Purged Audit Sessions. The bundle files are kept

The first two do not change sessions that are already deleted. The two deletes are refused when the filters match all the pairs.

Row colors follow the verdict: red for LIKELY-AGENT, yellow for REVIEW.
