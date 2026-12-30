# Shell handler automation

Lines sent by a handler program, not typed: token wrappers and automatic terminal upgrades.

Lines that a shell handler (a program that catches reverse shells) sends by itself:

1. a wrapper that sets two variables and prints them together to mark the end of the output
2. an echo of a token of 16 or more letters
3. an automatic terminal upgrade: TERM and SHELL exported and a pty started in one line
4. the lines in a burst (each less than 0.5 s after the one before) that holds one of the above

The points grow with the number of these lines.
