# Audit command
Import the ctf-audit session bundles that were synced onto the moderator server, so they can be reviewed under Moderation, Audit Sessions.

## archive
Move the bundles that were not changed for some days into `.archive` next to the bundles, so `import` no longer goes through them. The moderator interface, the merges and `import --bundle` or `import --force` still read them there. Their `.cache/<bundle>` stays where it is. Runs daily from cron on the moderator server.

Usage: `./backend/yii audit/archive [--days=10]`

* `--days`: archive the bundles whose folder and files were not changed for this many days (default 10). Keep it above the days the docker servers keep a finished bundle, or the next rsync copies it back

```
archived=120 kept=35 failed=0
```

## gzip-cache
Gzip the replay files and the summary of the bundles that are already imported, without importing anything. Needed once for the bundles imported before `import` gzipped them.

Usage: `./backend/yii audit/gzip-cache`

Each file of `.cache/<bundle>` becomes `<name>.gz` and the plain file is removed. The moderator interface reads and serves the gzipped files.

```
bundles=500 files=4120 failed=0
```

## compare
Compare the imported sessions of all players that are not suspended or deleted, and keep the matches for Moderation, Audit Matches. Runs daily from cron on the moderator server.

Usage: `./backend/yii audit/compare`

The sessions that have a player and a target, are analyzed and are not deleted take part, the archived ones too. The ignore list and the ignore start of each target are applied. A new match is `unreviewed`, a reviewed match that gets a new bundle goes back to `unreviewed`, an unreviewed match that is no longer found is removed and a reviewed one is kept. Nothing changes when the comparison fails.

```
sessions=500 matches=4 new=1 changed=0 reopened=0 removed=0
```

## rescore
Calculate the scores, the evidence and the verdicts of the sessions and merged sessions that are already imported again, with the points the analyzer has now. For a change of the points, it reads what is stored and no bundle.

Usage: `./backend/yii audit/rescore`

A verdict that a moderator changed is replaced, as when the session is analyzed again. The review status is kept. `old` counts the ones that were analyzed before their score could be calculated again, they need a re-analyze first.

```
sessions=500 changed=320 old=0
merged=210 changed=140 old=0
```

## evidence-types
Write the evidence types of the merged sessions that are already imported again, without importing anything. Needed once for the sessions that were imported before every kind of evidence got a single name, the same as on its evidence lines, for example `command pacing`, `pasted with markers` and `pasted by timing`.

Usage: `./backend/yii audit/evidence-types`

```
updated=40
```

## writeups
Compare the merged sessions that are already imported with the writeups of their targets, without importing anything again.

Usage: `./backend/yii audit/writeups`

For each merged session whose player has the headshot of the target, did not activate its writeups and is not suspended or deleted, the commands of the session are compared with the approved writeups that other players wrote for the target. The matches are saved on the merged session, `writeup` is added to its evidence types and the entry is listed in Audit Review even with the verdict `OK`.

```
pair 12/3: 2 commands in a writeup
checked=40 matched=1
```

## judge
Ask the LLM providers to judge the sessions and merged sessions that were queued with `Judge` in the moderator interface. Runs every minute from cron on the moderator server, one run at a time.

Usage: `./backend/yii audit/judge`

The queued ones are asked one after the other, the sessions first. The command waits for each answer as long as the `Timeout` of the provider allows, `0` is with no limit. A session that is too long for the `Context tokens` of the provider is asked about in parts: one request for notes on each part, then one for the verdict from all the notes, each with its own `Timeout`. The answer or the error is saved with the time it took and shown on the `LLM judgement` tab, and a failed one is not asked again. All the judgements are listed in Moderation, Audit, LLM Judgements. What is queued for a disabled provider waits until the provider is enabled, and is no longer queued when the provider is deleted. Nothing is asked while `module_llm_enabled` is off.

```
session 12: agent by Local llama.cpp
pair 7: HTTP 401 from OpenAI: Incorrect API key provided
judged=1 failed=1
```

## import
Add the bundles that have no `audit_session` row yet.

Usage: `./backend/yii audit/import [--bundle=NAME] [--force=1] [--incomplete=1]`

* `--bundle`: only import this bundle, also when it is archived
* `--force`: analyze and convert bundles that are already imported again, the archived ones too
* `--incomplete`: also import the bundles whose `meta.json` has no player or no target, or names a target that does not exist. They are skipped without it

For every new bundle it
* reads `meta.json` for the player and the target, and the first and last record for the start and end time
* runs the analyzer and saves the score, verdict, evidence and features
* runs `story.py` and saves the story of the session: the commands the player submitted with the first lines of their output, and the web requests the target received. It is shown first on the audit session page
* converts the session into the replay files, saved in `.cache/<bundle>` next to the bundle
* runs `summary.py` and saves `summary.json` next to the replay files: the player addresses, the web requests by sender, every command left after the healthcheck, docker exec, runc and the ignore list of the target, the lines typed on a terminal or sent to a shell over a socket, the ssh connections and logins, and where the flag codes of the target (plain, and encrypted for the player) were first seen. The replay lists only the captures of the processes the summary lists
* gzips the files of `.cache/<bundle>`: each one becomes `<name>.gz`
* for every player and target with a session, runs the analyzer, `story.py` and `summary.py` once more with `--merge` over all the sessions of the pair and saves the result in `audit_pair`, one row per player and target, with the kinds of evidence of the score in `evidence_types` for the list of Moderation, Audit Review. A target restart destroys and creates the target again, so one attempt is cut into several bundles. The merged result is shown on the merged sessions page, linked from each of the sessions. A pair is merged again by the next import when one of its sessions was added, analyzed again, restored or attached to another player or target. Deleting a session does not merge the pair again, its next merge leaves the session out. A pair whose sessions are all deleted keeps its row with the review status `deleted`, and goes back to `unreviewed` when one is restored
* compares each merged session with the writeups, as `audit/writeups` does
* sets the pair of a newly imported session back to `unreviewed`, when that session on its own has a verdict other than `OK` and at least `audit_review_min_commands` commands

The sessions queued with re-analyze on Moderation, Audit Sessions are analyzed again too, the archived ones included. They keep their player, target and review status.

A bundle that was deleted from the database in the moderator interface is not imported again, its files are kept. The bundles of players whose account is suspended, deleted or no longer in the database are not imported, analyzed again or merged, and `--force` and `--bundle` do not change that. They are counted as `suspended`. When the account is active again the next `import` takes them, the ones that `archive` moved meanwhile need `--bundle` or `--force`. A bundle without `meta.json` is still being recorded and is left for a later run. A bundle that is already imported is skipped, unless its analysis failed.

The command needs `audit_tools_path` set on the configure page and runs from cron on the moderator server. It runs outside the chroot and reads the bundles from `audit_path`. The moderator interface runs chrooted and reads the same files from `audit_chroot_path`, see [Sysconfig Keys](../Sysconfig-Keys.md).

```
bundle1: score 55 LIKELY-AGENT
bundle2: no meta.json yet, still recording
imported=1 skipped=12 purged=2 suspended=4 incomplete=3 live=1 failed=0 merged=2
```
