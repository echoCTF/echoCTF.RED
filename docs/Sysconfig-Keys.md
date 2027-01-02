# Sysconfig Keys
These are the system configuration keys used by the platform applications. Any key not set defaults to `false`.

## Flags (0 false, 1 true)

* `event_active`: Enable/Disable current event
* `player_profile`: Enable/Disable player profiles
* `profile_improvements_disabled`: Whether or not the profile improvement tab is disabled on player profiles (hides the Improvement tab and its widget)
* `player_require_approval` If player activation requires moderator approval first
* `player_require_identification` Whether players need to provide proof of ID during registration
* `all_players_vip`: Allow all players to have VIP features enabled
* `dashboard_is_home`: Enable/Disable dashboard as default home page for players
* `dashboard_graph_visible`: Enable/Disable dashboard activity graph for last 10 days
* `stream_record_limit`: Number of records to limit stream entries. A value of `0` disables limit.
* `teams`: Enable/Disable teams support
* `team_required` (optional): Enable/Disable requirement for teams
* `approved_avatar`: Enable/Disable automatic avatar approval
* `leaderboard_show_zero`: Show zero points on leaderboard
* `leaderboard_visible_after_event_end`: Show leaderboard after event end
* `leaderboard_visible_before_event_start`: Show leaderboard before event start
* `target_guest_view_deny`: Deny guests to target/view and target/versus
* `target_hide_inactive`: Hide inactive targets from the frontend listings. This includes upcoming powerups
* `network_view_guest`: Allow networks to be viewed by guests
* `force_findings_to_claim`: Enable the enforcement of players needing to have discovered the findings before claiming flags
* `maintenance`: Enable site-wide maintenance mode
* `maintenance_notification`: Send maintenance notification to everyone connected to the frontend interface. The popup can be dismissed but it always comes back. No other notifications are delivered.
* `disable_mailer`: Whether to disable or not the platform mailing operations
* `require_activation` Whether it is required for users to activate their accounts
* `disable_registration` Whether online registrations are allowed
* `team_visible_instances` Whether or not player instances are visible to the rest of the team by default otherwise the per-instance field `team_allowed` takes priority
* `guest_visible_leaderboards` Whether or not the leaderboard will be visible to guest users (this still respects the event start/end restrictions)
* `hide_timezone` Whether or not the Timezone information should be visible
* `disable_mail_validation`: Whether or not mail validation should be disabled
* `disable_ondemand_operations`: Whether or not to disable ondemand operations all together
* `instances_only`: Disable ondemand operations and support (power up, spin queue, shared IPs of ondemand targets) and let every player, VIP or not, spawn private instances. The `spins_per_day` limits still apply to instance spawns and reboots
* `profile_discord`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `profile_echoctf`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `profile_twitter`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `profile_github`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `profile_htb`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `profile_twitch`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `profile_youtube`: Whether the field will be visible under the player profile page. This is different than `profile_settings_fields`
* `team_only_leaderboards`: When enabled, only show team based leaderboards. All other leaderboards are hidden (including player profile ones)
* `writeup_rankings`: Whether or not writeup rankings will be visible on leaderboard
* `country_rankings`: Whether or not country rankings will be visible on leaderboard
* `player_point_rankings`: Whether or not player point rankings will be visible on leaderboard
* `player_monthly_rankings`: Whether or not player monthly rankings will be visible on leaderboard
* `player_request_delete_allow`: Whether or not to allow players to request deletion of their own account
* `module_smartcity_disabled`: Whether or not the smartcity module is disabled (hides the menu from backend)
* `module_speedprogramming_enabled`: Whether or not the Speed Programming module is enabled (hides the menu from backend also)
* `module_llm_enabled`: Whether or not the LLM module is enabled in the backend. When it is off or not set, everything that asks an LLM is hidden and refused. The saved providers and the queued sessions are kept. The LLM Providers and LLM Judgements menu items stay visible, disable them in Settings, MUI Menu
* `stream_player_target_help`: Whether or not to produce stream entries for players who activate writeups on a target. Applies to all activations, free and paid. Paid activations are charged through this stream entry, so `writeup_cost_percent` only takes effect while this is on.
* `writeups_use_require_xp`: Require the player score to be at least the target `required_xp` before activating writeups. See [Writeup Activations](Writeup-Activations.md)
* `log_failed_claims`: Log failed claim attempts? Wrong flags whose owner lookup exceeds `failed_claim_lookup_timeout`, or is skipped because the player had a lookup in the last 2 seconds, are only queued for the background scan when this is on. See [Failed Claims](Failed%20claim%20algorithm.md)
* `team_encrypted_claims_allowed`: Should we allow claims of flags across teams?
* `target_metadata_visible`: Whether or not metadata will be visible to normal players. Admins get to see the metadata no matter this settting.
* `disable_stream_tweet`: Whether the ability to tweed individual stream messages is disabled
* `disable_release_announcements`: Disables the new target banner on the frontend and the release emails (`./frontend/yii release/mail`). Empty (default) means they are enabled. See [Release announcements](console-commands/Frontend_Release.md)
* `event_finished`: Whether or not the event has finished.
* `apply_abuse_penalties`: Whether or not to apply abuse penalties at the end of an event. This applies both failed claims as well as `abuse` table points.

## String and numeric key/val pairs

* `writeup_rules` Your rules for writeup submissions
* `treasure_secret_key`: Encrypt flags per player?
* `event_name` A name for your event
* `frontpage_scenario` The event scenario displayed at the `frontend/`, landing page for guests.
* `offense_scenario` A scenario displayed to the users once they have signed into the frontend.
* `defense_scenario` A scenario displayed to the users once they have signed into the frontend.
* `spins_per_day` Limit allowed restarts per day per player
* `max_target_instances` Number of concurrent private target instances new players start with, each one for a different target (default: `1`). The value is copied to `player_spin.max_instances` when the player is created, and can be changed per player from the backend. Players over their limit get their most recently created instances scheduled for destruction by `cron/instances`
* `online_timeout` Timeout in seconds that a user is no longer considered online on the platform
* `challenge_home` Full path to folder that the challenges will be uploaded to. (default: `@web/uploads/`)
* `challenge_root` Web accessible folder that the challenges can be downloaded from. (default: `/uploads/`)
* `offense_registered_tag` PF tag used for registered offense users
* `defense_registered_tag` PF tag used for registered defense users
* `footer_logos`: HTML code to display logos for the event on the footer of the page. (PENDING)
* `site_description`: Text to be displayed on meta description and social media tags about the site
* `twitter_account`: The twitter account to link tweets to
* `twitter_hashtags`: The twitter coma separated hashtags for tweets
* `default_homepage`: Default page to redirect the users after login
* `bannedIPS`: Coma separated list of IPs and IP patterns to be denied access to the interface
* `members_per_team` (optional): How many members are allowed per team. There is no limit when it is not set or is 0
* `event_start`/`event_end` (optional): When the event starts and stops (timestamp)
* `registrations_start`/`registrations_end` (optional): When the registrations starts and stops (timestamp)
* `profile_visibility`: Set the default player profile visibility (users can still change settings)
* `profile_settings_fields`: Comma separated list of field names that the users are allowed to change (avatar,bio,country,discord,echoctf,email,fullname,github,htb,pending_progress,twitch,twitter,username,visibility,youtube)
* `profile_card_disabled_actions`: Comma separated list of disabled actions. Values include: badge, edit, profileurl, inviteurl, generate-token, copy-token, revoke, disconnect, delete.
* `admin_ids` (optional): Comma separated list of admin player IDs
* `admin_player:<PLAYER_ID>` (optional): Set a specific player ID as admin
* `target_new_days`: How many days is target considered as `new` on the frontend after creation
* `target_restart_log_interval`: Interval for restart logs, 0 means false (dont show restart log)
* `target_updated_days`: How many days the target is considered as `updated` on the frontend after update
* `discord_news_webhook`: A discord webhook url to send news and announcements to
* `pf_state_limits`: The content to be appended to the pass rules that enforces limits (default: `(max 10000, source-track rule, max-src-nodes 5, max-src-states 2000, max-src-conn 50)`). Add `pflow` to count player traffic on networks, instances and private networks, see [Player Target Traffic](Player-Target-Traffic.md)
* `force_https_urls`: Force URL generation to always be https (sets `_SERVER['HTTPS']=on`)
* `trusted_proxies`: Comma separated list of IPs and CIDR ranges (eg. `10.0.0.0/8,192.0.2.10`) of the reverse proxies or CDNs in front of the frontend. Requests that connect from one of them have the player IP read from `proxy_ip_header`, which the failed login, registration, password reset and verification limits, the signup/signin IP and `player_frontend_ip` all use. Requests from any other address are never trusted to set it, and only this header is trusted (`X-Forwarded-Host` and `X-Forwarded-Proto` stay ignored). Empty (default) means no proxy: players connect directly and the connecting address is the player IP.
* `proxy_ip_header`: Header that carries the player IP when `trusted_proxies` is set. Default `X-Forwarded-For`, use `CF-Connecting-IP` behind Cloudflare.
* `menu_items`: JSON encoded string of items to append to the frontend menu
* `event_end_notification_title`: Title to be used for a notification when the event ends
* `event_end_notification_body`: The body that will be used to send a notification to all players when the event ends
* `plus_writeups`: Number to add to the headshots to allow for writeup activations (eg. a value of `2` means that the player can have `player_headshots+2` writeups active at most). A value of `0` means that the player can have only as many writeups active as its own number of headshots.
* `writeup_stuck_hours`: Hours since the player's last own flag or finding on a target before writeups can be activated. The player needs at least one. Unset or `0` disables the check. See [Writeup Activations](Writeup-Activations.md)
* `writeup_cost_percent`: Percent (0-100) of the player's unclaimed points on a target charged to activate its writeups. The player score must be at least `writeup_cost_multiplier` times the cost, and remaining flags keep full points. Unset or `0`, or `stream_player_target_help` off, keeps the legacy 50% halving. See [Writeup Activations](Writeup-Activations.md)
* `writeup_cost_multiplier`: How many times the writeup activation cost the player score must be to activate (eg. `3` means a score of at least 3x the cost, leaving at least 2x after paying). Unset means `3`. See [Writeup Activations](Writeup-Activations.md)
* `claim_rate_limit`: Flag submissions allowed per `claim_rate_window` for a player. Right and wrong flags both count and submissions over the limit are refused. Unset disables the flag submission rate limit
* `claim_rate_window`: Seconds of the flag submission rate limit window. Unset means `10`
* `claim_rate_penalty`: Points taken once per window from a player who goes over `claim_rate_limit`, recorded in the stream. Needs `apply_abuse_penalties` not turned off. Unset or `0` only refuses the submissions. A player going over the limit is always written to the abuser table (reason `rapid_claim`), once per window
* `claim_lockout`: Flag submission lockout, off unless on. A team (a player without one) that makes more than `claim_lockout_wrong` wrong flags within `claim_lockout_window` cannot submit any flag, right or wrong, for `claim_lockout_duration`. Wrong flags are counted per team, rejected submissions never count. The failed claim counters are not touched. The lockout is written to the abuser table (reason `lockout`) with the time it ends
* `claim_lockout_wrong`: Wrong flags allowed within `claim_lockout_window`, one more locks out. Unset disables the lockout
* `claim_lockout_window`: Seconds of the sliding window the wrong flags are counted in. Unset disables the lockout
* `claim_lockout_duration`: Seconds the lockout lasts. The window starts again when it ends. Unset or `0` disables the lockout
* `avatar_generator`: If set to `Identicon` it will use that instead of Robohash
* `avatar_robohash_set`: Choose the set for when robohash is configured
* `mail_verification_token_validity`: How long will the mail verification tokens be active for. Can take intervals supported by php and `INTERVAL`, eg. 10 day, meaning 10 days from now
* `password_reset_token_validity`: How long will the password reset tokens be active for. Can take intervals supported by php and `INTERVAL`, eg. 10 day, meaning 10 days from now
* `event_finished_path`: The path to be create when a CTF event is finished (eg `/tmp/event_finished`)
* `penalty_per_fail`: Points to penalize per fail (eg. `100`). See [Failed Claims](Failed%20claim%20algorithm.md)
* `free_fail_allowance`: Grace fail allowance before penalty is applied (eg. `3`). When unset or `0` there is no allowance and every failed claim is penalized. See [Failed Claims](Failed%20claim%20algorithm.md)
* `failed_claim_lookup_timeout`: Seconds to look up the owner of a wrong flag (a flag that is another player's personal flag) on the spot. Past this the claim is logged as `failed_claim_pending` and the `ev_scan_failed_claims` event settles it later. Default `1`, can be fractional (eg. `0.5`). See [Failed Claims](Failed%20claim%20algorithm.md)
* `failed_claim_scan_players`: Players the `ev_scan_failed_claims` event checks per run (every minute) for each queued wrong flag. Default `1000`. See [Failed Claims](Failed%20claim%20algorithm.md)
* `offense_csp_header`: The offense CSP policy header name (eg `Content-Security-Policy-Report-Only`)
* `offense_csp`: The offense domain CSP policy
* `moderator_csp_header`: The moderator CSP policy header name (eg `Content-Security-Policy-Report-Only`)
* `moderator_csp`: The moderator domain CSP policy
* `audit_path`: Directory with the synced ctf-audit bundles, as seen by the console (default `/home/moderatorUI/ctf-audit`). See [Audit](console-commands/Audit.md)
* `audit_chroot_path`: The same directory as seen from inside the chroot the moderator interface runs in (default `/ctf-audit`)
* `audit_tools_path`: Directory with the audit tools used by `audit/import`. Required for the import
* `audit_python`: Python command used to run the audit tools (default `python3`)
* `audit_review_min_commands`: Merged sessions with fewer commands are not part of the review queue (`Start review` on the merged sessions page), and a new session with fewer does not reopen a reviewed one. Not set: no minimum
* `pflog_min`/`pflog_max`: min/max number of pflog interfaces to use for the match findings. Allows for splitting the findings load into multiple processes.

* `player_delete_inactive_after`: Delete players with status=9 (inactive) after X days. Can use SQL interval values eg. `10 DAY`.
* `player_delete_deleted_after`: Delete players with status=0 (deleted) after X days. Can use SQL interval values eg. `10 DAY`.
* `player_changed_to_deleted_after`: Update players with status=8 (changed) into status=0 (deleted) after X days. Can use SQL interval values eg. `10 DAY`.
* `player_delete_rejected_after`: Delete players that their registration was rejected (status=9 and approval=4) after X days. Can use SQL interval values eg. `10 DAY`.

* `dashboard_news_total_pages`: Total pages to display on dashboard news
* `dashboard_news_records_per_page`: Records per page on dashboard news

## Frontend API

* `api_bearer_enable` Enable Bearer authorizations API operations
* `api_claim_timeout` set the rate limit for the api claim. One request per `api_claim_timeout`+1 seconds
* `api_target_instances_timeout` set the rate limit for the target instances endpoint. One request per `api_target_instances_timeout`+1 seconds
* `api_target_spin_timeout` set the rate limit for the given target operation endpoints. One request per `api_target_spin_timeout`+1 seconds
* `api_target_spawn_timeout` set the rate limit for the given target operation endpoints. One request per `api_target_spawn_timeout`+1 seconds

## Rate limit

* `rate_limit_requests`: Rate limit number of requests
* `rate_limit_window`: Rate limit window in seconds for the requests above


## mail configuration

* `mail_from` Email address used to send registration and password reset mails from
* `mail_fromName` The name appeared on the email send for registration and password resets
* `dsn` A symphony mailer compatible DSN
* `mail_useFileTransport` Do not actually send mails, just save them in a file

Alternatively, instead of DSN the following keys can be used

* `mail_host` The mail server host to send mails through
* `mail_port` The mail server port to connect
* `mail_username` The username to authenticate to the mail server
* `mail_password` The password to authenticate to the mail server
* `local_domain` Set the EHLO mail used when sending mail
* `verify_peer_name` Verify the SSL peer name of the remote server when sending email
* `verify_peer` Verify the remote peer certificate when sending mail


## VPN specific keys

* `CA.csr` The CA CSR
* `CA.crt` The CA certificate
* `CA.key` The CA private key
* `CA.txt.crt` The text version of the CA certificate
* `vpn-ta.key` The OpenVPN TLS Auth key
* `vpngw` The VPN gateway IP or FQDN, that participants of the competition will have to connect to be able to access the targeted infrastructure.
* `vpn_ip_limit`: Maximum number of players that can be connected to the VPN at the same time from the same remote (public) IP address. A value of `0` (default) disables the limit. Players beyond the limit are rejected and notified. Remote IPs listed on `VPN IP Whitelist` and events with `all_players_vip` enabled are not limited. The limit can be raised for all players connected from the same IP by an active subscription, or an unexpired one-off purchase, of a product that has the `vpn_ip_limit` metadata key (see [Stripe](Stripe.md)), the highest value among the connected players applies.


## Application specific

* `platform_codename`
* `platform_version`


## Subscriptions Specific

* `subscriptions_emergency_suspend` Temporary suspend subscriptions
* `subscriptions_menu_show` Show subscriptions left side menu item to logged in users
* `subscriptions_feature_api`: Whether or not the buildin API should be a subscription based feature.
* `stripe_apiKey` Stripe API key
* `stripe_publicApiKey` Stripe public API Key
* `stripe_webhookSecret` Stripe webhook secret
* `stripe_automatic_tax_enabled` Enable Stripe automatic TAX
* `stripe_webhook_ips` List of IP's that are allowed to access the stripe webhook endpoint
* `stripe_webhookLocalEndpoint`: The local endpoint url for the receive of Stripe webhooks. Make it something unique and random so that its not easy to be hit by anyone.
* `stripe_url_prefix`: An optional prefix to add with the product, subscription and payment linkst of the backend (eg `acct_112345667/test/` for Stripe test mode).
* `sales_email`: Email address the **Contact us** button of `contact_only` products opens in the player's email client, with their details filled in. When empty the button is not shown. It also receives the notices that a grouping reached 90% of its limit and that it is full (see Frontend, Groupings, Grouping Limits).
* `sales_discord_webhook` (optional): Discord webhook url that receives the same grouping limit notices as `sales_email` (Settings, Configure, Sales Discord Webhook). When empty no Discord message is sent. The notices use the email templates `groupLimitWarning` and `groupLimitFull`. At signup they are sent after the response was sent to the player (PHP-FPM), so the signup does not wait for the mail. It also receives the sales, refunds, disputes, cancellations and failed payments of the Stripe webhook, see [Stripe](Stripe.md#discord-notices).

## Player Specific

* `academic_N`, `academic_Nlong`, `academic_Nshort`, `academic_Nicon` and `academic_grouping` are populated from the `grouping` table (backend, Frontend, Groupings)
* `academic_Nlong` Name for academic value `N` (starting at 0)
* `academic_Nshort` Short name for academic value `N` (starting at 0)
* `academic_Nicon` An icon name associated with this academic grouping (starting at 0)
* `academic_grouping` The number for the supported groups or (0) to Disable support for academic grouping of player activity
* `suspended_message` The message suspended players see on the suspended page. When not set the default message is used: "Your account has been suspended for violating our platform rules. Please contact our Discord support team to resolve this issue."
* `player_inactive_suspend` Enable the suspension of inactive players by the `player/suspend-inactive` command. When not set the command does nothing
* `player_inactive_suspend_after` How long a player can be inactive before the account is suspended, as a number followed by `YEAR`, `MONTH`, `DAY`, `HOUR`, `MINUTE` or `SECOND` (eg `10 DAY`, `1 YEAR`). The last activity is the newest of the last visit on the pUI, the last VPN connection, the last stream message and the last update of the profile of the player
* `player_inactive_suspend_warn_before` How long before the suspension the player is warned by mail, same format as above (eg `3 DAY`). When not set no warning is sent

**example:**

```sh
backend/yii sysconfig/set academic_grouping 2
backend/yii sysconfig/set academic_0 "SuperSite.com"
backend/yii sysconfig/set academic_1 "AnotherSite.com"
backend/yii sysconfig/set academic_0short "supersite"
backend/yii sysconfig/set academic_1short "anothersite"
backend/yii sysconfig/set academic_0icon "supersite.png"
backend/yii sysconfig/set academic_1icon "anothersite.png"
```


## Validator Configuration Keys

* `verification_resend_ip` A number of attempts an IP will stop being able to request verification resend email. `0` disables the verification completely
* `verification_resend_ip_timeout` the timeout for the verification resend_ip counter
* `verification_resend_email` A number of attempts a verification resend email can be requested per email. `0` disables the verification completely
* `verification_resend_email_timeout` the timeout for the verification resend_email counter
* `password_reset_ip` A number of attempts an IP will stop being able to request password resets. `0` disables the verification completely
* `password_reset_ip_timeout` The timeout for the reset_ip counter
* `password_reset_email` A number of attempts a password reset email can be requested per email. `0` disables the verification completely
* `password_reset_email_timeout` The timeout for the reset_email counter
* `signup_TotalRegistrationsValidator` Number of total registrations allowed per single IP overall on the platform. `0` Disables the check completely
* `signup_HourRegistrationValidator` Number of total registrations per IP allowed. `0` Disables the check completely
* `signup_StopForumSpamValidator` Percentage of confidence required before we mark an email offensive from StopForumSpam (eg `80`). `0` Disables the check completely
* `signup_VerifymailValidator` Enable or disable verifymail.io validator
* `verifymail_key` The API key for verifymail.io
* `signup_MXServersValidator` Enable/Disable validating `MX` and `IN A` DNS records for given domains. `0` Disables the check completely
* `signup_GroupingFilterValidator` Enable/Disable automatic assignment of the player grouping (`academic`) on signup using the Grouping Filters. It also requires `academic_grouping` to be enabled. `0` Disables the check completely
* `signup_CloudflareCountryValidator` Enable/Disable automatic assignment of the player country on signup from the Cloudflare `CF-IPCountry` header. `0` Disables the check completely
* `signup_GroupingNotice` Enable/Disable showing the signup grouping (the category and whether the IP, email or username matched) and asking the player to confirm it when a Grouping Filter matches. It also requires `signup_GroupingFilterValidator` to be enabled. `0` Disables the notice and the confirmation. Invite links always show them
* `failed_login_ip` A number of failed logins are allowed per IP. `0` Disables the check completely
* `failed_login_ip_timeout` timeout of failed login ip counter expires
* `failed_login_username` A number of failed logins are allowed per username. `0` Disables the check completely
* `failed_login_username_timeout` the timeout for the failed login_username counter.
* `username_length_min` min length for a username
* `username_length_max` max length for a username


## Dynamic Keys

* `player_type:PLAYER_ID`: The type of the player `offense`/`defense`
* `player:PLAYER_ID`:
* `team_player:PLAYER_ID`:
* `ovpn:PLAYER_ID`: Local IP of player in dotted octet notation
* `ovpn:LOCAL_IP`: The player ID of the vpn assigned local IP `LOCAL_IP`
* `ovpn_remote:PLAYER_ID`: The remote IP of the player
