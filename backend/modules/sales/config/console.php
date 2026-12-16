<?php
return [
  'controllerMap' => [
    'sales'=> [
      'class' => 'app\modules\sales\commands\CronController',
    ],
    'promo'=> [
      'class' => 'app\modules\sales\commands\PromoController',
    ],
    'migrate-sales' => [
        'class' => 'yii\console\controllers\MigrateController',
        //'migrationNamespaces' => ['app\modules\sales\migrations'],
        'migrationTable' => 'migration_sales',
        'migrationPath' => '@app/modules/sales/migrations',
        //'migrationPath' => null,
    ],
  ]
];
