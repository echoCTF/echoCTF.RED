# Reading time

The time from the end of the output to the next key. A person reads before typing, and reads longer when there is more to read.

Measured on terminals that send each key as it is typed, with at least 10 commands. Two parts:

1. median under 1 s from the output to the next key: none, it raises the score
2. correlation over 0.3 between the amount of output and the wait before the next key: the player reads longer after more output, it lowers the score
