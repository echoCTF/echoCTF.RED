The groupings of players and teams (their `academic` column). Group `0` is the public group.

The fields are:
* `ID`: Assigned when the grouping is created, the first one gets `0`. The grouping of a Community purchase never gets `0`, it starts from `1`
* `Name`, `Long name`, `Short name`, `Icon`: Written to the sysconfig keys `academic_N`, `academic_Nlong`, `academic_Nshort` and `academic_Nicon`, where `N` is the ID. Saving and deleting also set `academic_grouping` to the number of groupings

Deleting a grouping moves its players and teams to group `0` and deletes its grouping filters, grouping limit, news, invites and filter requests. Group `0` cannot be deleted.

Actions:
* `Import from sysconfig`: Adds the groupings of the `academic_N` sysconfig keys whose ID is not in the list, keeping their ID. An empty name is filled with the long name. Groupings already in the list are not changed
* `Trash button` (header of the last column): Deletes the currently filtered groupings, except group `0`. It is refused when the filter matches all of them

Community groupings have an owner, a player with an active subscription of a product with the `own_grouping` metadata key. They are created and deleted with the subscription. Deleting the owner deletes the grouping too.

* `Generate invite`: The envelope button of a grouping creates an invite link that any number of players can use, up to the grouping limit if it has one. Links are listed in Grouping Invites
* `Pending names`: A name and short name that the owner submitted. `Approve` writes them to the grouping and the sysconfig keys and notifies the owner. If the owner changed them after you opened the page, nothing is approved and you see the new ones. `Reject` discards them and notifies the owner
* `Pending filter requests`: `Approve` creates the grouping filter and notifies the owner, players who are already registered are not moved. `Reject` deletes the request and notifies the owner, who can submit another value
