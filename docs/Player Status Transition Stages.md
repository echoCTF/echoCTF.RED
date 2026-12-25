# Player Status Transition Stages

## 1. The five status values

| Value | Constant            | Meaning                                                                                                      |
| ----- | ------------------- | ------------------------------------------------------------------------------------------------------------ |
| 0     | `STATUS_DELETED`    | Soft-delete flag: `active=0`, account unusable; the row may still exist                                      |
| 1     | `STATUS_SUSPENDED`  | Suspended: can authenticate, but every request is redirected to `/site/suspended`, which logs the player out. `player_suspend.type` tells a suspension by an administrator (`manual`) from one for inactivity (`inactivity`) |
| 8     | `STATUS_UNVERIFIED` | Email (re-)verification pending - set only when a player changes their email address                         |
| 9     | `STATUS_INACTIVE`   | Fresh registration, email not yet verified                                                                   |
| 10    | `STATUS_ACTIVE`     | Fully playable account                                                                                       |

A second flag `player.active` (tinyint) is toggled alongside status; login (`Player::findByUsername`) requires `active=1 AND status IN (10, 1)`.

## 2. Transitions

| #   | From → To                                                      | Trigger                                                                                                                                                                                                                                | Code                                                                                                                                    |
| --- | -------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | _(new)_ → **INACTIVE (9)**                                     | Signup with sysconfig `require_activation=true`: `active=0`, verification token generated (`player_token`, type `email_verification`), `emailVerify` (or `pendingApproval`) mail sent                                                  | `frontend/models/forms/SignupForm.php` `signup()`; default-status rule in `frontend/models/PlayerAR.php`                                |
| 2   | _(new)_ → **ACTIVE (10)**                                      | Signup with `require_activation=false`: `active=1`, no token, no mail                                                                                                                                                                  | same as #1                                                                                                                              |
| 3   | **INACTIVE (9) / UNVERIFIED (8)** → **ACTIVE (10)**            | Player clicks `site/verify-email?token=...`: sets `status=10, active=1`; if the old status was 9 it fires `NEW_PLAYER` (avatar, badge, signin IP)                                                                                      | `frontend/models/forms/VerifyEmailForm.php` `verifyEmail()`, invoked from `frontend/controllers/SiteController.php` `actionVerifyEmail` |
| 4   | **ACTIVE (10)** → **UNVERIFIED (8)**                           | Player changes their email in profile settings: new token + `emailChangeVerify` mail                                                                                                                                                   | `frontend/models/forms/SettingsForm.php` `save()`                                                                                       |
| 5   | **INACTIVE (9) / UNVERIFIED (8)** → _(unchanged)_              | "Resend verification email" (rate-limited per IP/email); template chosen by current status (`emailVerify` vs `emailChangeVerify`)                                                                                                      | `frontend/models/forms/ResendVerificationEmailForm.php`                                                                                 |
| 6   | **INACTIVE (9) / ACTIVE (10) / DELETED (0)** → **DELETED (0)** | Admin "Set Deleted": `status=0, active=0` (soft delete)                                                                                                                                                                                | `backend/modules/frontend/controllers/PlayerController.php` `actionSetDeleted`                                                          |
| 7   | _any_ → _row removed_                                          | Admin Delete / Delete filtered: real `ActiveRecord::delete()` - hard delete of the `player` row                                                                                                                                        | `PlayerController.php` `actionDelete`, `actionDeleteFiltered`                                                                           |
| 8   | _any_ → _archived + removed_                                   | Admin Ban / Ban filtered (`Player::ban()`): copies the row into the `banned_player` table with `banned_at`, then hard deletes it                                                                                                       | `backend/modules/frontend/models/Player.php` `ban()`                                                                                    |
| 9   | **INACTIVE (9) / SUSPENDED (1)** → **ACTIVE (10)**             | Admin "Activate" button: `status=10, active=1` (plus `approval=3` when approval mode is on). Deletes the `player_suspend` row and sets `profile.updated_at` to now, which restarts the inactivity count. `saveWithSsl()` creates the SSL keys when the player has none, which is the case after a suspension                 | `PlayerController.php` `actionActivate`                                                                                                 |
| 10  | _any_ → **SUSPENDED (1)**                                      | Admin "Suspend" (player grid and profile quick actions, with a message and reason popup) or Create on the Player Suspensions page: saves a `player_suspend` row (`type=manual`, `message` is shown to the player, `reason` is for administrators only), sets `status=1` and deletes the SSL keys of the player. `BaseController` redirects the player to `site/suspended`, which logs the player out and shows the message | `PlayerController.php` `actionSetSuspended`, `PlayerSuspendController.php` `actionCreate`, `PlayerSuspend::suspend()`, `frontend/components/BaseController.php`, `SiteController.php` `actionSuspended` |
| 11  | _any_ → _archived + removed (automated)_                       | CLI `player/check-stopforumspam` bans players whose email matches StopForumSpam above the configured confidence → `ban()`                                                                                                              | `backend/commands/PlayerController.php` `actionCheckStopforumspam`                                                                      |
| 12  | **ACTIVE (10)** → **SUSPENDED (1)** (automated)                | CLI `player/suspend-inactive`, when sysconfig `player_inactive_suspend` is on and the last activity of the player is older than `player_inactive_suspend_after`: saves a `player_suspend` row (`type=inactivity`), sets `status=1`, deletes the SSL keys and mails the `inactivitySuspended` template. The `inactivityWarning` template is mailed once before, `player_inactive_suspend_warn_before` ahead | `backend/commands/PlayerController.php` `actionSuspendInactive`, `PlayerSuspend::suspend()` |
| 13  | **SUSPENDED (1)** → **ACTIVE (10)** (by the player)           | "Reactivate my account" button of the suspended page, only for a suspension of `type=inactivity`. Signed token (10 minutes) from `site/suspended`, checked by `site/reactivate`: `status=10`, SSL re-created, `player_suspend` row deleted, `profile.updated_at` set to now. The player is not logged in | `frontend/controllers/SiteController.php` `actionReactivate` |

### Stripe subscription

When an administrator or a command suspends, deletes or bans a player, or the status is changed to `0`, `1` or `9` in the player form, Stripe is asked to cancel the subscription of the player at the end of the paid period (`PlayerSubscription::cancelAtPeriodEnd()`). A plan change that is scheduled in Stripe is dropped. `UNVERIFIED (8)` keeps the subscription.

1. When Stripe refuses or cannot be reached, the player is not changed and the error is shown or logged.
2. Activating the player again does not resume the subscription.
3. A player who deletes their own account has the subscription canceled at once.

## 3. Automated transitions - MySQL event scheduler

Account cleanup is **not** done by the PHP cron (`backend/commands/CronController.php` never touches `player.status`). It is done by **MySQL events** defined in `schemas/echoCTF-events.sql`, which call stored procedures in `schemas/echoCTF-routines.sql`. The scheduler is toggled with `SET GLOBAL EVENT_SCHEDULER=ON/OFF` via `backend/commands/MaintenanceController.php` (`maintenance/start` / `maintenance/stop`).

**Event `player_maintenance` - runs EVERY 1 DAY → procedure `player_maintenance()`.** Each rule fires only if its sysconfig key is set (the value is an SQL interval, e.g. `10 DAY`):

| sysconfig key                                                          | SQL executed                                                                     | Transition                                           |
| ---------------------------------------------------------------------- | -------------------------------------------------------------------------------- | ---------------------------------------------------- |
| `player_delete_inactive_after`                                         | `DELETE FROM player WHERE status=9 AND ts < NOW() - INTERVAL {X}`                | **INACTIVE (9)** never verified → row removed        |
| `player_delete_rejected_after` (only if `player_require_approval > 0`) | `DELETE FROM player WHERE status=9 AND approval=4 AND ts < NOW() - INTERVAL {X}` | rejected registration (already mailed) → row removed |
| `player_changed_to_deleted_after`                                      | `UPDATE player SET status=0 WHERE status=8 AND ts < NOW() - INTERVAL {X}`        | **UNVERIFIED (8)** → **DELETED (0)** (soft)          |
| `player_delete_deleted_after`                                          | `DELETE FROM player WHERE status=0 AND ts < NOW() - INTERVAL {X}`                | **DELETED (0)** → row purged from the table          |

**Event `ev_player_token_expiration` - runs EVERY 10 SECONDS → procedure `expire_player_tokens()`:** deletes expired rows from `player_token` (verification, password-reset and API tokens). Once a verification token has expired, the account can no longer self-verify and is left for `player_maintenance` to handle.

Timed lifecycle of a non-active account: **9** (inactive signup, never verified) → row deleted after `player_delete_inactive_after`; **8** (email changed, never re-verified) → **0** after `player_changed_to_deleted_after`; the resulting **0** → row purged after `player_delete_deleted_after`.

**CLI `player/suspend-inactive` - run from cron (for example once a day).** Does nothing unless the sysconfig key `player_inactive_suspend` is on and `player_inactive_suspend_after` is set. Only players with `status=10`, `active=1` that are not admins (`admin_ids` of `backend/config/params.php`, sysconfig `admin_ids`, `admin_player:ID`) are checked. With `--silent` no mail is sent and the warning step is skipped, the overdue players are only suspended.

| sysconfig key                         | Meaning                                                                                                      |
| ------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| `player_inactive_suspend`             | Turns the check on and off                                                                                   |
| `player_inactive_suspend_after`       | Inactivity before the suspension, an interval such as `10 DAY` or `1 YEAR`                                   |
| `player_inactive_suspend_warn_before` | How long before the suspension the warning is mailed, such as `3 DAY`. Not set means no warning             |

The last activity of a player is the newest of `player_last.on_pui`, `player_last.on_vpn`, the newest `stream.ts` of the player, `profile.updated_at`, and `player.created` when there is none. The command:

1. Removes the warning of players that show activity after it or that are not active any more.
2. Suspends the players whose last activity plus `player_inactive_suspend_after` has passed: `ACTIVE (10)` → `SUSPENDED (1)` with a `player_suspend` row of `type=inactivity`, SSL keys deleted, `inactivitySuspended` mail sent.
3. Warns the players that reach the suspension within `player_inactive_suspend_warn_before`: the `inactivityWarning` mail is sent and a `player_inactivity_notice` row is saved, so the warning is sent once. These players are yellow in the backend player grid.

`STATUS_SUSPENDED (1)` is outside the model's allowed validation range `[10, 8, 9, 0]` (`PlayerAR::rules()`), so it cannot be set through the admin edit form. It is set by the Suspend actions of transition #10 and by `player/suspend-inactive` (transition #12), and no MySQL event sets it.

## 4. Approval sub-flag (only when sysconfig `player_require_approval=true`)

Runs _inside_ INACTIVE (9) until activation; stored in `player.approval`:

| Value | Meaning                       | Set by                                                     |
| ----- | ----------------------------- | ---------------------------------------------------------- |
| 0     | default after signup          | signup                                                     |
| 1     | admin approved                | `PlayerController::actionApproveFiltered`                  |
| 2     | approval/activation mail sent | `MailAction` (1→2), CLI `player/mail`                      |
| 3     | rejected / processed          | `actionReject` (also `actionActivate`, `actionSetDeleted`) |
| 4     | rejection mail sent           | `MailAction` (3→4)                                         |

A rejected account (status still 9, approval=4) is then hard-deleted by `player_maintenance` after `player_delete_rejected_after`.
