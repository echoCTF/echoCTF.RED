Create a new banned player entry to add an email or a username to the platform ban list.

Form fields include:
* `Old ID`: The old player id for this ban
* `Username`: The username to ban, SQL LIKE wildcards are supported
* `Email`: The email address to ban, SQL LIKE wildcards are supported
* `Registered At`: When the player account was registered
* `Banned At`: When the ban was placed, set to the current time on save

Empty fields never match.
