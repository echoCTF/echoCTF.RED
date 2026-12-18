Manage news items and (optionally) post on
<a href="/index.php?r=settings/sysconfig/view&id=discord_news_webhook" target="_blank" title="Discord Webhook Sysconf">discord webhook</a>.

Entries are posted to the discord webhook with the discord button of the listing, or with the `Post to Discord` checkbox when creating or updating an entry. Any `<discord what=channel id=CHANNEL_ID title="#channel-name">` tag in the body is sent to Discord as a channel mention (`<#CHANNEL_ID>`) and is shown as its `title` on the platform.

These news items are displayed by default on the <a href="//<?=Yii::$app->sys->offense_domain?>/dashboard" title="Frontend Dashboard page" target="_blank">frontend dashboard page</a>.

The listing displays the following fields:
* `ID`: The unique ID of the entry
* `Title`: The title of the news item
* `Category`: A category for the entry. It supports HTML so you can use images such as `<img src="/images/news/category/target-migration.svg" width="25px" alt="">`
* `Created At`/`Updated At`: A date showing when the new item was created and when was the last time it got updated.
* `Mailed At`: When the entry was mailed to the players that opted in to receive emails (`./frontend/yii release/mail`). Only new target news from the last 24 hours are mailed, empty means it is waiting to be mailed.