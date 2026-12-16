Update an existing news item to be displayed on <a href="//<?=Yii::$app->sys->offense_domain?>/dashboard" title="Frontend Dashboard page" target="_blank">frontend dashboard page</a>

The form includes the following fields:
* `Title`: The title of the news item
* `Category`: A category for the entry. It supports HTML so you can use images such as `<img src="/images/news/category/target-migration.svg" width="25px" alt="">`
* `Body`: The content for the new item (supports HTML).
* `Grouping`: The grouping (academic) of the players that see and get mailed this entry. `All` means it is visible to everyone.
* `Mailed At`: When the entry was mailed to the players that opted in to receive emails. Empty means it is waiting to be mailed (only new target news from the last 24 hours are mailed), set a date to skip it.
