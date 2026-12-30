# Polished typed commands

The share of the lines the player sent that chain several operators or are very long.

The lines typed or pasted on a terminal and the lines sent to a shell over a socket count, the lines a shell handler sent do not. A line is polished by the same rule as the programs started: 2 or more of `|`, `&&` and `;` or longer than 120 characters. The share of polished lines among the lines sent:

1. over 50%: high, +20
2. over 25%: polished, +10
