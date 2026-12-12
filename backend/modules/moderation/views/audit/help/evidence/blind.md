# Blind session

A shell ran many different commands but no command input was captured on any channel.

Not an agent signal and the score is not changed. It makes the verdict at least REVIEW (REVIEW-BLIND when the score alone gives OK) so that a person looks.

It fires when all of these are true:

1. a shell ran at least 20 commands, after the first 30 s of the container
2. at least 8 of them are different programs (a cron job repeats a few, a player enumerating a machine does not)
3. no command input was captured on any channel (terminal, TCP, pipe or unix socket)

The shell is being driven over a channel the sensor does not record (a web shell under an unlisted process, UDP, an implant in memory), or its input was dropped. The line lists the number of commands, the number of different programs and the most used ones.
