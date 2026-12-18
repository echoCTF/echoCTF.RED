Finds the email domains of your players that fail the MX server validation. Choose your filters and press `Scan`, the check does a DNS lookup per domain and can take a while.

The scan form fields:
* `Player status`: Only scan players with this status, defaults to active
* `Min players`: Skip domains with fewer players than this, 0 scans every domain
* `Skip domains`: Comma or newline separated domains to leave out, eg `gmail.com`
* `Academic`: Only scan players of this academic grouping, shown when player grouping is enabled

The results list one row per failing domain:
* `Players`: The players with an email on the domain, each links to the full profile and has a delete icon
* `Domain`: The email domain
* `Error`: Why the domain failed validation

Per domain actions:
* Notify: Sends the active players of the domain a notification to change their email address
* Delete: Deletes the active players of the domain
