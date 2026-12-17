Add or edit a saved query of the Saved Queries page. The query is stored in the database table `saved_query`, nothing is read from a file.

## Fields

1. **Key**: the short name of the query, 1 to 16 uppercase letters or digits starting with a letter (for example `P4`). The key is unique, it is shown on the page, used in the links and chosen by the promo campaigns. It cannot change after the query was saved, to rename a query add a new one and delete the old one.
2. **Group**: the heading the query is listed under. Start typing, the existing groups that match are suggested. Choose one of them, or choose the entry `New group: <what you typed>` to start a new group. Typing without choosing an entry does not set the group. A group cannot contain quotes, backslashes, `<` or `>`. The promo campaigns only offer the queries of the group `Player email lists`.
3. **Title**: the name shown on the page and in the campaign drop-down.
4. **Description**: optional text shown under the title, say what the query returns and whether it contains personal data such as emails.
5. **SQL**: one `SELECT` (or `WITH ... SELECT`) statement.
6. **Show chart**: ticked (the default) draws a chart of the rows on the Run page when they can be drawn. Untick it for a query whose chart is not useful, the page then shows the table only.

## What is checked when you save

1. The statement must start with `SELECT` or `WITH`.
2. Only one statement is allowed, a `;` at the very end is removed and a `;` anywhere else (outside quotes and comments) is refused.
3. `INTO OUTFILE`, `INTO DUMPFILE` and `LOAD_FILE()` are refused.
4. The database must accept it. It is run with `EXPLAIN` in a read only transaction, so a typo in a table or column name is reported here and not when the query is run.

Every run (the page, the CSV and the promo campaigns) is made in a read only transaction too, so a query cannot change data.

## Queries for a promo campaign

A query that lists the players of a promo campaign must be in the group `Player email lists` and must return a column named `player_id` (preferred, a player cannot change it) or `username`, any other column is ignored. Use the same columns as `P1` and `P2` so the same list can also be downloaded for a mailing.

Only admins can add, edit and delete queries. A query that a promo campaign uses cannot be deleted.

## Date range

Use the placeholders `:start` and `:end` where the query has a date window, for example `WHERE created_at >= :start AND created_at < :end`. The Run page then shows two date fields and the CSV uses the same dates, the end date is not included. The placeholders can be used more than once and are not replaced inside quotes or comments. Without a choice the range is the complete calendar months before this month, 24 months by default. A first line `-- range 12 months` sets another number of months. The save check runs the query with the default range.

A query that a promo campaign uses always runs with the default range.
