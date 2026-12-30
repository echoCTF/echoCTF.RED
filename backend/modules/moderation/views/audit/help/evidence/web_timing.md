# Steady web requests

A run of web requests from one User-Agent sent at even gaps of seconds, as a program waiting for each answer does.

The web requests the player sent are grouped in runs of one User-Agent. A run counts with at least 10 requests. It is steady when the median gap is from 0.5 s to 10 s and the spread of the gaps (the standard deviation divided by the mean) is under 0.5. The points grow with the number of requests.

A scanner sends many requests a second, a person clicks at uneven gaps. A program that waits for each answer before it decides the next request sends them at steady gaps of seconds.
