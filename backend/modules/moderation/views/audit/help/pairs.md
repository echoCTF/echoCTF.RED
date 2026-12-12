The sessions of one player on one target, merged and analyzed as one.

When a target is restarted it is destroyed and created again, so one attempt of a player is cut into several bundles, and each one alone may have too few commands to be judged. `audit/import` finds the sessions of the same player and target, whatever the time between them, and analyzes them together. Every player and target with a session is listed, also with one. Sessions set as deleted are not merged.

Columns:
1. `Id`: the id of the pair
2. `Player` and `Target`
3. `Bundles`: the number of sessions merged
4. `Score` and `Verdict`: the analyzer on all the sessions together. Hover the score to see how many different types of evidence make it
5. `Review Status`: what a moderator decided about the pair
6. `Started At` and `Ended At`: the first start and the last end of the sessions
7. `Analyzed At`: when the pair was merged
8. `New`: how many bundles were added after you set the review status of the pair, filter it to find the pairs to look at again. Setting the review status again clears it. A pair with no review status set has none
9. `Stale`: a session of the pair changed and `audit/import` merges the pair again at its next run

Row buttons:
1. the merged page of the pair
2. the sessions of the pair in the Audit Sessions list

Row colors follow the verdict: red for LIKELY-AGENT, yellow for REVIEW.
