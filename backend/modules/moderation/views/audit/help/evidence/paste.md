# Pasted with markers, pasted by timing

How much of the terminal input arrived as large single writes or inside paste markers instead of typed keys.

Input can be pasted in two ways, each has its own line and evidence type.

1. `pasted with markers`: the player's terminal marked the text as pasted, so it is certain
2. `pasted by timing`: no markers, but many characters arrived at once. A program that sends a command looks the same

Each line says how many of the lines entered on a terminal were pasted that way. The points of pasting are counted once, on one of the two lines, the other has +0. How many points depends on the share of the typed input that was pasted:

1. over 85%: +30
2. over 50%: +18
3. over 20%: +8

On a terminal that sends a whole line at a time every line arrives whole, so the size of a write says how long the command was, not that it was pasted. There only text between paste markers counts as pasting, and long lines (more than half of the input in writes of 8 or more characters) give +8 on a `pasted by timing` line of their own.
