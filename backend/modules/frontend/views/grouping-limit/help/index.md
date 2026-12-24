Caps how many players the grouping filters can put into a group (the `academic` column of players) at signup. A group without a row here has no limit.

The fields are:
* `Grouping`: The group the limit applies to. Only one row per group
* `Product`: (optional) A product that has the `players` metadata. It only fills `Max players` and `Ends at`, it is not linked to the group afterwards
* `Fill Ends at from the product`: When checked and a product with the `days` metadata is selected, `Ends at` is set to today plus that many days when you save, replacing what is typed. It is checked by default on a new limit and unchecked when you edit one. Uncheck it to type your own date or to leave `Ends at` empty for a limit that never ends
* `Max players`: The most players the group can have, counting those that have not verified their email yet. When empty it is filled from the `players` metadata of the product. A value you type wins over the product. `0` closes the group, it does not mean unlimited. To remove a limit delete the row
* `Ends at`: (optional) After this date no new players get into the group: signups that match a filter of it get group `0`, also when `Strict` is checked. Its invite links are refused with a message that the group is full or expired. The group and its members stay. Empty means the limit never ends
* `Email notices` and `Discord notices`: Turn the email and the Discord notices of the limit on or off
* `Discord webhook`: (optional) A Discord webhook url (https) that also receives the Discord notice, for example the one of the customer
* `Group administrator email`: (optional) The administrator of the group. Also receives the notices
* `90% notice template` and `Full notice template`: The email templates of the two notices
* `90% notice sent` and `Full notice sent` (form): Read only. Filled when the notice is sent, see the view page
* `Strict`: What happens to a new player that matches a filter of a full group. Not strict (the default): the player registers and gets group `0`, and is shown the message after registering. When their IP matches, the signup page also warns them that the group is full or expired and that they will not join it. Strict: the signup is refused and the player sees the message as an error
* `Message for the player`: (optional) The whole text the player sees in both cases above. A new limit starts with the default text, which changes with the `Strict` checkbox until you edit it. Empty: the default text, "Registration is closed for your group, there are no seats left. Please contact your group administrator." when strict, "The seats of your group are full, so you joined the public platform instead. Please contact your group administrator." when not strict

Actions:
* `View`: All the details of a limit, with the players of the group per status
* `Validate limits and send notices` (list): Checks every limit now and sends the notice that is due, the 90% notice when the group is at 90% or more of its limit and below 100%, the full notice when it is at the limit or above. Use it after creating or changing a limit, or after moving players between groups. A notice that was already sent is not sent again, reset it first to send it again
* `Reset the notices sent` (view page and list): Clears `90% notice sent` and `Full notice sent` so the notices are sent again the next time the group is at 90% or full. Changing `Max players` does the same

Notices: when a group reaches 90% of `Max players`, and when it is full, one notice of each is sent. They go by email to the `Sales email` (Settings, Configure) and to the `Group administrator email` of the limit, and to Discord at the `Sales Discord Webhook` (Settings, Configure) and the `Discord webhook` of the limit, each only when set. `Email notices` and `Discord notices` of the limit turn each channel on and off, both are on for a new limit. With both off nothing is sent and the notices stay pending, so turning one on later still sends them. The text is an email template (Content, Email Templates), the title of the template is the subject. Each limit chooses its templates with `90% notice template` and `Full notice template`. A new limit starts with `groupLimitWarning` and `groupLimitFull`, and when the choice is empty or the chosen template no longer exists those are used. Copy them under another name to write the text of one customer. The variables of the templates are `$grouping`, `$groupName`, `$used`, `$max`, `$percent`, `$product`, `$endsAt`, `$strict` and `$limit`. The notice is checked on every signup that matches a filter of the group, also when the signup is put in group 0 or refused because the group is full, so a group that is already full sends it with the next signup. It is sent once per limit, and it counts as sent only when at least one email or Discord message was delivered. When no address or webhook is set, the channels are off, or every delivery fails, the notice stays pending and is tried again at the next check. A limit that has ended sends nothing.

When a group is full a new player that matches a filter of that group is handled as set by `Strict`. Players already in the group are never moved. A closed group does not stop an admin from setting the group by hand in the player form, a warning is shown after saving when the group is over its limit.

The columns of the list are:
* `Grouping`, `Product`, `Max players`: The group, the product of the license and the limit
* `Counted players`: The number of players in the group that count towards the limit. It includes the active players and the ones that have not verified their email yet (status unverified or inactive). Suspended and deleted players are not counted, so it can be lower than the number of players you see in the group elsewhere
* `Strict`: Whether a full group refuses the signup
* `Closed`: Yes when `Counted players` reached `Max players` or the limit has ended
* `Created at` and `Updated at`: When the limit was created and last changed. Limits created before these columns existed show them empty until they are saved
* `Ends at`: The last column. After it no new players get into the group

Every column has a search box in the header row (`Strict` and `Closed` are Yes/No dropdowns, `Grouping` is a dropdown of the groups that have a limit) and every column can be sorted. The rest of the details (email and Discord settings, the templates, the message, the players by status and the notices sent) are on the `View` page of the limit.

`90% notice sent` and `Full notice sent` (view page): When the admin was told that the group reached 90% of its limit and that it is full. Each notice is sent once, `not sent` means not yet. Changing `Max players` clears both so the admin is told again for the new limit.

Group Report: the CSV header of a group with a limit shows the product, the player limit and the end date.
