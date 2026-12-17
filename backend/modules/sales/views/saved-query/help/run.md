Runs one saved query and shows its first 100 rows, a chart when the rows can be drawn and the SQL.

**Date range**: A query that uses the placeholders `:start` and `:end` in its SQL shows two date fields. The start date is included, the end date is not. `Apply` runs the query for the dates, `Default range` goes back to the complete calendar months before this month. A date that is not a real date, or a start that is not before the end, shows an error and runs the default range. A query without the placeholders runs as it is saved and shows no date fields. The default range is 24 months, a first line `-- range 12 months` in the SQL sets another number of months.

**Chart**: The chart is made from the rows, nothing has to be set up. A query whose `Show chart` is unticked (Edit) shows the table only.
* A chart needs at least 2 rows
* The label is the first column with text that is different in every row
* Columns named `id`, ending in `_id` or `_active`, and `difficulty` are not drawn, they are keys and flags
* When the labels are months (`2026-01`) every number column is a line, up to 8, the legend names them. Percentages (a column whose name has the part `percent`, `percentage`, `pct`, `ratio` or `rate`, for example `growth_percent`) get a second chart, so counts and percentages never share an axis. A column keeps the same color on both charts. Columns after the 8th are named under the chart as not drawn
* For other labels the chart is a bar chart of one number column, the first 30 rows in the order of the query. The column with the largest total is drawn first, buttons above the chart switch the column
* A query whose rows cannot be drawn this way, for example a cohort table with the same month in many rows, shows the table only
* Negative values are drawn below or left of a zero line
* Pointing at a dot or a bar shows its exact value

**Download CSV**: Downloads all the rows for the dates on the page, a wrong date in the link downloads the default range. A cell that starts with `=`, `+`, `-`, `@`, a tab or a carriage return gets a `'` in front, so a spreadsheet does not run it as a formula. Numbers, also negative ones, are left as they are.

Every run is made in a read only transaction.
