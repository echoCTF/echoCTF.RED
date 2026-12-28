One session: the recording of one container run of one player on one target, with what the analyzer found.

The header shows the verdict and the score, the player and the target, whether the player got the headshot, the writeups of the target and whether the player activated them, the time of the session, the bundle version and when it was analyzed. When the player has more sessions on the target, a link opens them merged as one.

Controls:
1. `Save review status`: what you decided about the session. Reviewed (looked at, with no other decision), Confirmed agent, Confirmed human, Inconclusive, Unreviewed or Deleted
2. `Change verdict`: replaces the verdict the analyzer gave
3. `Delete from the database`: removes the row and adds the bundle to the Purged Audit Sessions so it is not imported again. The bundle files are kept

Tabs:
1. `Evidence`: the lines that make the score, each with the points it adds or takes away. The question mark next to a line explains it. A paste line shows how many commands were pasted, when that is known. Hover a percentage to see the numbers it comes from. On older records a percentage has no numbers when they cannot be worked out. `Show the N behind it` lists the commands or texts that the line is about, identical ones once with `(repeated X times)`
2. `Analyzer features`: everything the analyzer measured, as JSON. The evidence lines are made from these
3. `Session story`: what the player did, in order. The header has the duration, when the player became active and how many commands were left out (healthcheck, ignored, runc, before the first command). `Commands` lists each line the player submitted with the time from the player start, the channel (a terminal or the kind of socket a shell read it from), the input (typed, pasted, unknown, shell handler, pipeline; a command lists all that apply and the filter finds it by any of them), the user (uid) that ran it, and the first lines of the output. `Web requests` are the requests the target received, grouped by method and path with the process that served them
4. `Session summary`: what happened in the session. The header has the addresses of the player, the web requests by sender, the number of commands and the flags seen. `Flags` lists the flag codes found in the session with the process and channel that showed them, the treasure they belong to, whether the form is the one the target gives and whether the player claimed it. `Actions` lists the web requests, commands, lines sent to a shell and ssh logins in time order. A line shows its channel and all its input types, and the `What` filter finds it by any of them
5. `Attach session`: only shown when the session has no player or no target. It sets the missing one
6. `Commands`: every program started in the session, in time order. `Offset` is the time from the first one and `Gap` from the previous one. The programs of the healthcheck are one HEALTHCHECK row and the stages of one pipeline are one PIPELINE row, both expand. The plus button adds the command to the ignore list of the target, with the binary (Exe) and user (uid) of that row and a description that names the session and the moderator. `Hide ignored` leaves out the commands that the ignore list of the target leaves out of the analysis. `Repeated commands` lists the commands that ran many times
7. `Timeline`: the recorded events of the session, with the time, the kind (EXEC, IN, OUT, SIZE or GAP), the stream, the bytes, the user, the peer and the event
8. `Traffic`: the packets and bytes between the player and the target. They are the totals of the player on the target, not only of this session
9. `Replay`: the terminal captures. `Play` opens a capture in a player, `download` saves it. `Download bundle` saves the whole bundle
10. `Add abuser entry`: records the session as an abuser entry of a player, with the evidence lines as the text
