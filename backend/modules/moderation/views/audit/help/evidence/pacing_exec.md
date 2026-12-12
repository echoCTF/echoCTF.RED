# Exec pacing

The median time between the programs started in the container, used when too few typed commands were captured.

Used when fewer than 10 commands were captured on any input channel. The gaps are then measured between the programs started in the container.

Programs started less than 0.5 s apart are one command (a pipeline, a script or `sh -c` start several), so the gap is measured between such groups. The container boot is left out: the first 30 s, or when there is player input, everything more than 2 s before the first input. The gaps over a restart of the target are left out. The levels are the same as for the command pacing:

1. median under 2.5 s: uniform pacing, +25
2. median from 2.5 s to under 5 s: fast pacing, +15
3. median from 5 s to under 9 s: quick pacing, +5
4. median of 9 s or more: nothing

The output of the commands is not looked at.
