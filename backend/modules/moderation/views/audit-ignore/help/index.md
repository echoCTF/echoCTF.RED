The command lines that are left out of the analysis of the sessions of a target, or of every target. Use it for what the target runs by itself, such as a cron job or a healthcheck, so that it is not taken for the player.

The list is read by `audit/import`. The sessions that were already imported change when they are imported again with `--force=1`.

Columns:
1. `Target`: the target the entry is for, `All targets` when it applies to every target
2. `Command`: the command line, as the Commands tab of a session shows it
3. `Description`: what the entry is for
4. `Binary (exe)`: the binary that ran. When set, a program matches only if its exe, as the Commands tab shows it, is this one
5. `User (uid)`: the user id that ran it, 0 is root. When set, a program matches only if it ran as this user
6. `Regex`: `Exact` matches the whole command line. `Regular expression` is searched in the command line
7. `Tree`: `With tree` also leaves out the programs started by the match, through their parent. `Match only` leaves out the match alone

`Add an entry` creates one. The Repeated commands page of a session and the plus buttons of its Commands tab add exact entries for you.
