The groupings of players and teams (their `academic` column). Group `0` is the public group.

The fields are:
* `ID`: Assigned when the grouping is created, the first one gets `0`
* `Name`, `Long name`, `Short name`, `Icon`: Written to the sysconfig keys `academic_N`, `academic_Nlong`, `academic_Nshort` and `academic_Nicon`, where `N` is the ID. Saving and deleting also set `academic_grouping` to the number of groupings

Deleting a grouping moves its players and teams to group `0` and deletes its grouping filters, grouping limit and news. Group `0` cannot be deleted.

Actions:
* `Import from sysconfig`: Adds the groupings of the `academic_N` sysconfig keys whose ID is not in the list, keeping their ID. An empty name is filled with the long name. Groupings already in the list are not changed
