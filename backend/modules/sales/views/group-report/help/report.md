Progress of the active players of one group, for the owner of an institution, a class, a team or any other group. The group is the `academic` column of players, set at signup by the grouping filters or by hand in the player form.

Every value counts only what happened inside the period, so a player who registered before the period started shows only the activity of the period. The period is optional: an empty `From` means from the beginning, an empty `To` means until today.

Columns:
* `Username`: links to the full profile of the player in the backend
* `Points`: the sum of the points the player earned in the period (the `stream` points, which add up to the player score)
* `Solved`: machines solved (headshots) in the period
* `First solve` and `Latest solve`: date of the first and of the last machine solved in the period
* `Beginner`, `Basic`, `Intermediate`, `Advanced`, `Expert`, `Guru`, `Insane`: machines solved in the period by the difficulty of the machine
* `VPN days`: number of different days with a VPN connection in the period
* `Last VPN`: the last VPN connection in the period
* `Last activity`: the last scoring event in the period

Empty dates mean nothing happened in the period.

Click a column title to order by it, click it again to reverse the order. The default is `Points`, highest first. Players without a value in the column go last.

When the group has a limit (Frontend, Grouping Limits) the header of the page shows the product, the player limit with how many of them are used (`N of M used`) and the end date of the license. The used players are the ones that count towards the limit: the active players and the ones that have not verified their email yet, so the number can be higher than the active players of the table.

`Download CSV` has the same table in the same order, with two extra columns, `Profile` (the link to the player's profile on the frontend) and `Name` (the full name of the player). It also has a header with the group, the period, the number of active players, the product, player limit, how many of them are used (`N of M`) and end date of the license when the group has a limit (Frontend, Grouping Limits), and the list of players without a VPN connection in the period so the educator can follow them up.
