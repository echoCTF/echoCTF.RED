# Frontend Release command

* `release/mail`: Mail the new target news to the players that opted in

## Release announcements

When targets go live the platform adds a "new target" entry to the news. Release announcements make the players notice it, with a banner on the frontend and an email.

1. **Banner**: logged in players see the newest "new target" news entry of the last 3 days at the top of the page. The player can close it and it stays closed for that entry
2. **Email**: `./frontend/yii release/mail` mails the "new target" news of the last 24 hours that were not mailed yet, one email per player with a link to each entry. It only mails active players that opted in with the **I want to receive emails** checkbox of their profile settings. The checkbox only shows when `mail_optin` is in the `profile_settings_fields` sysconfig key
3. Each news entry is marked as mailed (`mailed_at`) before the mails go out, so a failed run does not send it twice. Clear `Mailed At` of a news entry in the backend to have it mailed again, or set a date to skip it
4. The email is not sent automatically, schedule `./frontend/yii release/mail` with cron, for example every 15 minutes
5. Set the `disable_release_announcements` sysconfig key (Settings -> Sysconfig -> Configure, **Disable release announcements**) to turn off both the banner and the emails
