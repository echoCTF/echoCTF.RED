Lists the abuse records raised against players, eg failed flag claims and claims of other teams' flags.

The displayed fields include:
* `ID`: The record id
* `Username`: The player the record is about, links to the full profile
* `Title`: The record body, or the title when the body is empty
* `Reason`: The abuse reason
* `Model` / `Model ID`: The object the record is about
* `Points`: The penalty points of the record
* `Resolved`: Whether the record has been dealt with
* `Created At` / `Updated At`: When the record was created and last updated

The page provides the following actions:
* `Create Abuser`: Add a record by hand
* `Truncate Abuser`: Delete every record
* The trash icon on the header row deletes every record matching the current filters, it refuses when the filters match every record (use truncate instead)
* Per record: view, update, delete and, for unresolved records, analyze
