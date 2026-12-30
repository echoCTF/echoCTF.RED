The sessions of the players on the targets that the ctf-audit sensor recorded. One row is one bundle, the recording of one container run of one player on one target. `audit/import` (a cron job) adds the new bundles, analyzes them and scores them. The list is for finding players who cheat, in particular with an LLM or an agent.

The score is a risk indicator to shortlist sessions for a person to look at. It is not a proof.

By default only the sessions with the review status `Unreviewed` are listed. Set the review status filter to see the others, deleted ones included. The sessions of players whose account is suspended or deleted are not listed, whatever the filters, until the account is active again.

`Command contains`, above the grid: type a text and press `Search` or Enter to list only the sessions with a command that holds it. It works together with the filters, and the buttons in the header of the action column apply to what is listed.

Row colors:
1. grey: the review status is Deleted
2. green: the review status is Confirmed human
3. red: the verdict is LIKELY-AGENT
4. yellow: the verdict is REVIEW, REVIEW-BLIND or REVIEW-GAPS
5. no color: anything else

Columns:
1. `Id`: the id of the session in the database
2. `Bundle`: the first 8 characters of the bundle name, the full name on hover. It opens the session
3. `ver`: the bundle version
4. `Player` and `Target`: who played what. A session with no player or no target can be attached from its page by an admin
5. `Lifetime`: the seconds from the start to the end of the session, the duration on hover
6. `Casts`: the number of terminal captures that can be played in the Replay tab
7. `Score`: the analyzer score from 0 to 100. Hover it to see how many different types of evidence make it
8. `Verdict`: what the score says. LIKELY-AGENT is a score of 45 or more, REVIEW is 20 or more, OK is less. REVIEW-BLIND and REVIEW-GAPS are sessions whose score alone would be OK but that have a blind session or recording gaps, see the evidence help in the session
9. `Review Status`: what a moderator decided: Unreviewed, Reviewed, Confirmed agent, Confirmed human, Inconclusive or Deleted
10. `Started At` and `Ended At`: the first and the last record of the bundle

Row buttons, 2, 4 and 5 for admins only:
1. view the session
2. the repeated commands of the session, to add them to the ignore list of its target
3. the traffic of the player and the target
4. set the session as deleted: it keeps its row with the review status Deleted, it is hidden from the default list and it is left out the next time its pair is merged, which the deletion itself does not start
5. delete the session from the database: the row is removed and the bundle is added to the Purged Audit Sessions, so `audit/import` does not import it again. The bundle files are kept

The buttons in the header of the action column are for admins only. They apply to all the sessions matching the filters, not only to the page you see, and ask for a confirmation with the number of sessions:
1. set the review status, `Deleted` sets the sessions as deleted
2. set the verdict
3. re-analyze: the sessions are queued and the next `audit/import` analyzes them again, with the current points and ignore list. They keep their player, target and review status, a verdict set by hand is replaced
4. delete from the database. It is refused when the filters match all the sessions
