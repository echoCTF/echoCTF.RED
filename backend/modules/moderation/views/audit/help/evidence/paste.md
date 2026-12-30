# Pasted with markers, pasted by timing

How many of the lines entered on a terminal were pasted instead of typed.

Input can be pasted in two ways, each has its own line and evidence type.

1. `pasted with markers`: the player's terminal marked the text as pasted, so it is certain
2. `pasted by timing`: no markers, but many characters arrived at once. A program that sends a command looks the same

Each line says how many of the lines entered on a terminal were pasted that way. The points of pasting are counted once, on one of the two lines, the other has +0. They grow with the number of pasted lines and with their share of all the lines.

On a terminal that sends a whole line at a time every line arrives whole, so the size of a write says how long the command was, not that it was pasted. There only text between paste markers counts as pasting, and long lines give a few points on a `pasted by timing` line of their own.
