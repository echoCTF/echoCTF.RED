Analyze an abuse record before deciding on a penalty.

For failed flag claims with an empty body, the claimed flag is looked up and the body is filled with who the flag belongs to, the target and the treasure. When the flag belongs to another player, the reason becomes `claim_other_team` and the points `-1500`. When the flag is the player's own, the body says it is a false alarm.

The form fields:
* `Body`: The record details, prefilled by the analysis
* `Reason`: The penalty reason
* `Points`: The penalty points

The page provides the following actions:
* `Save` / `Save with Giver`: Both save the record and, when the claimed flag belongs to another player, creates a `flag_shared` record of `1500` points for the player who leaked it
* `Delete`: Delete the record
