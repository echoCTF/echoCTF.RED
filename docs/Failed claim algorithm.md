# Failed flag claim algorithm

![Failed flag claim flow](Failed_claim_flow.svg)

## Legend

1. **Taker:** the player submitting the flag.
2. **Giver:** the player the flag belongs to.
3. **Failed-flag penalty:** `penalty_per_fail` points, taken from the taker.
4. **Other-team penalty:** the treasure points, or 1500 if the treasure has 0 points, taken from the taker and from the giver.
5. **Pending:** the owner is not known yet. At claim time the claim is handled as having no owner, so the taker is told it is an unknown flag and only the failed-flag check applies. Its record is saved as `failed_claim_pending`, so the background scan searches for the owner later.

## Claim time

1. **Entry:** after the rate limit and lockout checks, if the code matches no flag the taker can claim and no used-up flag, `handleFailedClaim` runs.
2. **Counter:** 1 is added to the taker's failed claims counter (`player_counter_nf`, metric `failed_claims`).
3. **Owner lookup:**
   1. If the taker had a lookup in the last 2 seconds, the lookup is skipped and the claim is marked pending.
   2. Otherwise the lookup runs, limited to `failed_claim_lookup_timeout` (default 1 second). It returns the owner, or no owner. No owner also happens when `treasure_secret_key` is not set.
   3. If the lookup times out, the claim is marked pending. Any other database error is thrown, nothing is charged or recorded, and the counter is already added.
4. **Failed-flag check:** if the counter, including this claim, is above `free_fail_allowance`, the taker gets the failed-flag penalty (`penalty_per_fail` points). An unset or 0 `free_fail_allowance` means no allowance, so every failed claim gets the penalty.
5. **Other-team check:** if the owner was found, the taker and the giver each get the other-team penalty. That is the treasure points, or 1500 if the treasure has 0 points.
6. **Charging:** if `apply_abuse_penalties` is off, nobody is charged and the records get 0 points. Otherwise each penalty is a negative `abuse` row in the stream.
7. **Records** (only when `log_failed_claims` is on):
   1. No owner: `failed_claim` for the taker.
   2. Pending (skipped or timed out): `failed_claim_pending` for the taker, which queues it for the scan.
   3. Owner found: `failed_claim` for the taker (only when over the allowance), `claim_other_team` for the taker, and `flag_shared` for the giver.
   4. If `log_failed_claims` is off, no record is written, so a pending claim is never scanned.

## Background scan

Event `ev_scan_failed_claims`, every 30 seconds.

1. It does nothing if `treasure_secret_key` is not set.
2. For each flag with `failed_claim_pending` records:
   1. **Not in flag format:** the records change to `failed_claim`, with no further charge.
   2. **Search:** it checks the next `failed_claim_scan_players` players (default 1000), skipping the takers queued for that flag.
   3. **Owner found:** the queued records change to `claim_other_team`, with points overwritten by the other-team penalty (0 if `apply_abuse_penalties` is off). If `apply_abuse_penalties` is on, each queued taker and the giver are charged the other-team penalty once per queued record. A `flag_shared` record is then added for the giver per queued record.
   4. **Not found, end of the player list reached:** the records change to `failed_claim`, with no further charge.
   5. **Not found, players left:** it saves its position and continues on the next run.
