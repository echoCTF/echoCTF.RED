Saved read-only business queries. Each query is a row of the database table `saved_query` with a single `SELECT`. Admins add, edit and delete queries on this page. The queries that existed before the table (`B1` to `Y4`, `P1` to `P3`) were copied into it by the migration `m261216_150000_create_saved_query_table`, the file `backend/modules/sales/queries.php` is not read any more.

Actions:
* `Run`: Runs the query and shows the first 100 rows, a chart when the rows can be drawn and the SQL. A query that uses `:start` and `:end` also has a date range, see the help of that page
* `Download CSV`: Runs the query again and downloads all the rows as a CSV file with a header row. A cell that a spreadsheet would run as a formula gets a `'` in front
* `Edit`: Changes the group, title, description, SQL or `Show chart` of the query, the key cannot change
* `Delete`: Deletes the query, a query that a promo campaign uses cannot be deleted
* `Add Query`: Adds a new query, see the help of that page for the fields and the checks

A query is checked with the database when it is saved and every run is made in a read only transaction.

The queries are listed under their group, in the order they were added. The groups of the queries that came with the platform:
* `Machine popularity`: `B1` to `B4`
* `Registrations and VPN activity`: `C1` to `C3` and `P3` (monthly VPN connected players)
* `Spins and target instance audit`: `D1` to `D3`
* `Activity stream classifications`: `E1`
* `Difficulty engagement and VPN retention`: `F1`, `F2`
* `Year over year comparison`: `Y1` registrations, `Y2` target completions and finishers, `Y3` VPN players, each month of the last 12 complete months next to the same month a year earlier with the growth in percent. `Y4` is a summary of the last 12 months against the 12 months before
* `Player email lists`: `P1`, `P2`, the lists of the business proposal (first send and 5 Jan send). They are also the player lists of the promo campaigns (Sales, Promo Campaigns), a campaign gives each player of the list a code of their own. A query used for a campaign must return a `player_id` column (preferred, a player cannot change it) or a `username` column

The queries `B3`, `C1` to `C3`, `D1`, `D3`, `E1`, `F1` and `F2` use the placeholders `:start` and `:end`, their date range can be changed on the Run page. Without a choice the range is the last 12 or 24 complete calendar months, as before. The other queries use dates relative to today, they need no editing.

A query of the group `Player email lists` that returns a `player_id` or `username` column can be chosen as the players of a promo campaign (Sales, Promo Campaigns).

**NOTE**: `P1` and `P2` return player email addresses. Only admins can open this page.
