# Command pacing

The median time between two commands the player submitted. Short and even gaps are what an agent does.

The time between two consecutive commands the player submitted: an Enter on a terminal, or a line sent to a shell that has no terminal. Only the moment of the submit counts. The output of the command and how long it ran are not looked at.

The score uses the median of all the gaps, and only with at least 10 commands. The gaps over a restart of the target are left out. The levels:

1. median under 2.5 s: uniform pacing, +25
2. median from 2.5 s to under 5 s: fast pacing, +15
3. median from 5 s to under 9 s: quick pacing, +5
4. median of 9 s or more: nothing

A person reads the output and thinks before the next command. An agent sends the next command as soon as it has the result, in steady short gaps. A command that runs for a long time makes its gap long as well.

The word before "pacing" says where the commands were seen: a terminal (command), a shell without a terminal (non-tty command), or both.
