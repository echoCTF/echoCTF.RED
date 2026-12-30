# Cursor position requests

Programs ask the terminal where the cursor is. A real terminal answers, a script driving the shell does not.

Some programs send the terminal a request for the cursor position. A terminal emulator on the player side answers it.

1. the requests were answered: it lowers the score
2. two or more requests with no answer: there is no terminal emulator behind the shell, it raises the score

The points grow with the number of requests.
