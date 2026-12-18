Update an existing news item to be displayed on <a href="//<?=Yii::$app->sys->offense_domain?>/dashboard" title="Frontend Dashboard page" target="_blank">frontend dashboard page</a>

The form includes the following fields:
* `Title`: The title of the news item
* `Category`: A category for the entry. It supports HTML so you can use images such as `<img src="/images/news/category/target-migration.svg" width="25px" alt="">`
* `Body`: The content for the new item (supports HTML). To link a Discord channel use `<discord what=channel id=CHANNEL_ID title="#channel-name">`. When the entry is posted to Discord it is sent as a channel mention (`<#CHANNEL_ID>`), on the platform it is replaced by the `title`. `CHANNEL_ID` is the last number of the channel link (right click the channel and choose Copy Link).
* `Grouping`: The grouping (academic) of the players that see and get mailed this entry. `All` means it is visible to everyone.
* `Post to Discord`: Posts the entry to the discord news webhook after saving. It is only shown when the <a href="/index.php?r=settings/sysconfig/view&id=discord_news_webhook" target="_blank" title="Discord Webhook Sysconf">discord webhook</a> is set.
* `Mailed At`: When the entry was mailed to the players that opted in to receive emails. Empty means it is waiting to be mailed (only new target news from the last 24 hours are mailed), set a date to skip it.
