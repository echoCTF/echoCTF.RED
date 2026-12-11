An entry of the ignore list of a target.

1. `Target id`: the id of the target. Leave it empty to apply the entry to every target
2. `Command`: the command line as the Commands tab shows it, the arguments joined by spaces
3. `Description`: what the entry is for, for the moderators
4. `Regex`: the command is a Python regular expression searched in the command line. Anchor it with `^` and `$` to match the whole line
5. `Tree`: also leave out the programs linked to the match by their parent, including the parents chain of bundle version 3

Sessions that were already imported change when they are imported again with `--force=1`.
