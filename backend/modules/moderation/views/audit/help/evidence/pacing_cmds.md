# Command pacing

The longest run of commands in a row that the player submitted with almost the same time between them. Gaps that repeat like that are what a program does.

A command is an Enter on a terminal, or a line sent to a shell that has no terminal. Only the moment of the submit counts. A line that repeats the one before, a one-character line (an answer at a prompt) and a line of the same write as the one before are left out.

The run has at least 3 commands, and its largest gap is at most 10% more than its smallest. A gap over a restart of the target ends a run. The line shows the number of commands of the run and its smallest and largest gap, and the list shows the commands of the run. The points grow with the length of the run.
