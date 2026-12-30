The bundles that `audit/import` does not import.

A bundle is added here when a session is deleted from the database, so that the next import does not bring it back. The bundle files are kept on disk.

1. `Add a bundle`: adds a bundle name by hand, so that it is not imported
2. The button in the row removes the entry. `audit/import` then imports the bundle again, unless the account of its player is suspended or deleted
3. `Remove the N entries matching the filters`: removes all the entries that match the filters of the grid, all of them when there is no filter. The bundles are imported again by the next `audit/import`
