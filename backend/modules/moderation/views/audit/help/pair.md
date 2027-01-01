The sessions of one player on one target, merged and analyzed as one by `audit/import`. A restart of the target creates it again, so one attempt is cut into several bundles. Merged, they are one session: the ids of the processes are kept apart per bundle, the time the target was down is not counted as the player pausing, and each restart is an entry in the story and the summary.

Every part of the result can be traced to its bundle: the lines and rows say which bundle they come from, and the grid lists each bundle with its own score and verdict.

Without the headshot, the findings and treasures of the target that the player has not found yet are listed under the header.

The bundles recorded by an older sensor are listed in a warning at the top, each with what can be wrong in its result.

Controls: they apply to all the sessions of the pair.
1. `Save review status`: Reviewed, Confirmed agent, Confirmed human, Inconclusive, Unreviewed or Deleted. It is kept when the pair is merged again. A bundle that arrives after it sets the pair back to `Unreviewed` and is flagged at the top of the page until you set the review status again
2. `Change verdict`: replaces the verdict. It is replaced by the analyzer when the pair is merged again, which happens when a session is added, restored or changed. Deleting a session does not merge the pair again
3. `Delete from the database`: removes the sessions and the pair, and adds the bundles to the Purged Audit Sessions. The bundle files are kept

The grid is the one of the Audit Sessions list, for the sessions of the pair. Deleted sessions are listed too, in light red. `Restarts` lists for each restart the bundle before, the bundle after and how long the target was down.

Tabs:
1. `Evidence`: the lines that make the score of the merged session. Hover a percentage to see the numbers it comes from, older records do not always have them. Hover a time in the lists of the tabs to see its full date and time in UTC, older records do not always have it. A paste line shows how many lines were pasted, when that is known. The paste lines are in one group, `pasting`, closed until it is clicked, with their lines and points added up. The two polish lines, `polished executed commands` and `polished typed commands`, are in one group, `polishing`, the same way, with their points added up. The two pacing lines, `command pacing` and `exec pacing`, are in one group, `pacing`, the same way, with their points added up. The question mark explains a line and each line says which bundle it comes from. Behind a line, each command has its offset and its pid on the Commands tab. A repeated one lists them all when it is clicked. Without a pid no program was found for it, and `-` is for a session analyzed before they were saved. The commands and web requests behind the evidence are yellow on the `Commands`, `Session story`, `Session summary` and `Timeline` tabs, hover one to see its evidence. Identical commands or texts are listed once with `(repeated X times)`. Above the lines, `Commands found in a writeup` lists the commands that are also in an approved writeup of the target by another player, for a player with the headshot who did not activate the writeups. The author links to the profile and `View writeup` to the writeup
2. `Analyzer features`: what the analyzer measured on the merged session, as JSON, with the sessions and restarts of the merge
3. `Session story`: what the player did across the bundles, with the restarts. A Bundle column tells where each command is from. Hover `shell handler` to see which one it is, when that is known. A click on the `...` after an output shows all of it, up to 1 MB, as long as the files of that bundle are not deleted
4. `Session summary`: the same for the summary: flags, web requests, commands and ssh logins, with the restarts, the bundle of each row and the `...` after an output
5. `Commands`: the programs started in all the bundles, one after the other. The Bundle filter shows one bundle. `Hide HEALTHCHECK` leaves out the HEALTHCHECK rows, `Hide scripts` the programs that a script started, which are one SCRIPT row for each run of it, `Hide ignored` the commands that the ignore list of the target leaves out of the analysis and `Hide not analyzed` the programs the analysis does not count, all on by default except `Hide scripts`. Sessions imported before `Hide not analyzed` existed show all their programs until they are imported again, and the ones before the SCRIPT rows existed show the programs of a script as plain rows. A SCRIPT row is yellow when a program in it is evidence. `Offset` and `Gap` are inside each bundle
6. `Timeline`: the recorded events of all the bundles, one after the other, with a Bundle column
7. `Traffic`: the packets and bytes between the player and the target, which are totals and not per session
8. `Replay`: the terminal captures of each bundle
9. `LLM judgement`: asks an LLM if the merged session was played by a person or by an agent, as on the page of a session. It is asked about the pair as one session, the judgements of its sessions are on their own pages
10. `Add abuser entry`: records the pair as an abuser entry of a player
