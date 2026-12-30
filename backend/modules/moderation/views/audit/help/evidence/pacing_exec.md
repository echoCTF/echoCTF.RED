# Exec pacing

The longest run of programs started in the container, in a row, with almost the same time between them.

Programs started less than 0.5 s apart are one command (a pipeline, a script or `sh -c` start several), so the gap is measured between such groups. The container boot is left out: the first 30 s, or when there is player input, everything more than 2 s before the first input.

The run has at least 3 groups, and its largest gap is at most 10% more than its smallest. A gap over a restart of the target ends a run. The programs started by the commands listed under `command pacing` are left out, they are counted there. The line shows the number of groups of the run and its smallest and largest gap, and the list shows the run. The points grow with the length of the run.
