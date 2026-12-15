Caps how many players the grouping filters can put into a group (the `academic` column of players) at signup. A group without a row here has no limit.

The fields are:
* `Grouping`: The group the limit applies to. Only one row per group
* `Product`: (optional) A product that has the `players` metadata. It only fills `Max players` and `Ends at`, it is not linked to the group afterwards
* `Fill Ends at from the product`: When checked and a product with the `days` metadata is selected, `Ends at` is set to today plus that many days when you save, replacing what is typed. It is checked by default on a new limit and unchecked when you edit one. Uncheck it to type your own date or to leave `Ends at` empty for a limit that never ends
* `Max players`: The most players the group can have, counting those that have not verified their email yet. When empty it is filled from the `players` metadata of the product. A value you type wins over the product. `0` closes the group, it does not mean unlimited. To remove a limit delete the row
* `Ends at`: (optional) After this date the limit no longer applies and the grouping filters assign the group as if there was no limit. Empty means the limit never ends
* `Group administrator email`: (optional) The administrator of the group. Also receives the notices
* `90% notice template` and `Full notice template`: The email templates of the two notices
* `90% notice sent` and `Full notice sent` (form): Read only. Filled when the notice is sent, see the list
* `Strict`: What happens to a new player that matches a filter of a full group. Not strict (the default): the player registers and gets group `0`, and is shown a notice after registering that the seats of the group are full. Strict: the signup is refused and the player sees the message as an error
* `Message for the player`: (optional) The whole text the player sees in both cases above. A new limit starts with the default text, which changes with the `Strict` checkbox until you edit it. Empty: the default text, "Registration is closed for your group, there are no seats left. Please contact your group administrator." when strict, "The seats of your group are full, so you joined the public platform instead. Please contact your group administrator." when not strict

Notices: when a group reaches 90% of `Max players`, and when it is full, one notice of each is sent. They go by email to the `Sales email` and to the `Group administrator email` of the limit, and to the `Sales Discord Webhook`, each only when set (Settings, Configure). The text is an email template (Content, Email Templates), the title of the template is the subject. Each limit chooses its templates with `90% notice template` and `Full notice template`. A new limit starts with `groupLimitWarning` and `groupLimitFull`, and when the choice is empty or the chosen template no longer exists those are used. Copy them under another name to write the text of one customer. The variables of the templates are `$grouping`, `$groupName`, `$used`, `$max`, `$percent`, `$product`, `$endsAt`, `$strict` and `$limit`. The notice is sent when a player signs up, once per limit. A limit that has ended sends nothing.

When a group is full a new player that matches a filter of that group is handled as set by `Strict`. Players already in the group are never moved. A closed group does not stop an admin from setting the group by hand in the player form, a warning is shown after saving when the group is over its limit.

The columns of the list are:
* `Max players`: The limit of the group
* `Counted players`: The number of players in the group that count towards the limit. It includes the active players and the ones that have not verified their email yet (status unverified or inactive). Suspended and deleted players are not counted, so it can be lower than the number of players you see in the group elsewhere
* `Closed`: Yes when `Counted players` reached `Max players` and the limit has not ended

* `90% notice sent` and `Full notice sent`: When the admin was told that the group reached 90% of its limit and that it is full. Each notice is sent once, empty means not sent yet. Changing `Max players` clears both so the admin is told again for the new limit
* `Created at` and `Updated at`: When the limit was created and last changed. Limits created before these columns existed show them empty until they are saved
* `Ends at`: The last column. After it the limit no longer applies

Every column has a search box in the header row (`Closed` is a Yes/No dropdown) and every column can be sorted.

Group Report: the CSV header of a group with a limit shows the product, the player limit and the end date.
