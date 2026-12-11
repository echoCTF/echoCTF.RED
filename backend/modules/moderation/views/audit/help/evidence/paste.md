# Pasted input

How much of the terminal input arrived as large single writes or inside paste markers instead of typed keys.

A person types in small writes with 50 to 400 ms between them. A command handed over by a program arrives as one large write. Only one paste line is scored, the levels are not added. On a terminal that sends each key as it is typed, the share is the larger of the share of large writes and the share of text between paste markers:

1. over 85%: paste-fed input, +30
2. over 50%: heavy pasting, +18
3. over 20%: frequent pasting, +8

On a terminal that sends a whole line at a time every line arrives whole, so the size of a write says how long the command was, not that it was pasted. There only text between paste markers counts as pasting, with the levels above, and long lines (more than half of the input in writes of 8 or more characters) give +8.
