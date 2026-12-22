<?php
$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$cache = require __DIR__ . '/cache.php';
$cookieValidationKey = require __DIR__ . '/validationKey.php';
$cache['options'] = [
  \Memcached::OPT_NO_BLOCK => true,
  \Memcached::OPT_TCP_NODELAY => true,
];

$config = [
  'id' => 'pui2',
  //'language' => 'el-GR',
  'sourceLanguage' => 'en-US',
  'name' => 'echoCTF.RED Mycenae',
  'basePath' => dirname(__DIR__),
  'charset' => 'UTF-8',
  'bootstrap' => [
    'log',
    'app\extensions\MemcacheUrlManagerBootstrap',
    'subscription'
  ],
  'aliases' => [
    '@bower' => '@vendor/bower-asset',
    '@npm'   => '@vendor/npm-asset',
    '@appconfig' => realpath(dirname(__FILE__)),
  ],
  'modules' => [
    'speedprogramming' => [
      'class' => 'app\modules\speedprogramming\Module',
    ],
    'api' => [
      'class' => 'app\modules\api\Module',
    ],
    'subscription' => [
      'class' => 'app\modules\subscription\Module',
    ],
    'game' => [
      'class' => 'app\modules\game\Module',
    ],
    'challenge' => [
      'class' => 'app\modules\challenge\Module',
    ],
    'tutorial' => [
      'class' => 'app\modules\tutorial\Module',
    ],
    'help' => [
      'class' => 'app\modules\help\Module',
    ],
    'target' => [
      'class' => 'app\modules\target\Module',
    ],
    'network' => [
      'class' => 'app\modules\network\Module',
    ],
    'team' => [
      'class' => 'app\modules\team\Module',
    ],
  ],
  'components' => [
    'formatter' => [
      'class' => app\components\Formatter::class,
    ],
    'i18n' => [
      'translations' => [
        'yii' => [
          'class' => 'yii\i18n\PhpMessageSource',
        ],
        'app*' => [
          'class' => 'yii\i18n\PhpMessageSource',
          'basePath' => '@app/messages',
          'sourceLanguage' => 'en-US',
          'fileMap' => [
            'app' => 'app.php',
            'app/error' => 'error.php',
          ],
        ],
      ],
    ],
    'assetManager' => [
      'bundles' => [
        'yii\captcha\CaptchaAsset' => [
          'sourcePath' => null,
          'js' => ['js/yii.captcha.min.js',],
        ],
        'yii\bootstrap4\BootstrapAsset' => [
          'sourcePath' => null,
          'css' => [],
        ],
        'yii\validators\ValidationAsset' => [
          'sourcePath' => null,
          'js' => ['js/yii.validation.min.js'],
        ],
        'yii\widgets\ActiveFormAsset' => [
          'sourcePath' => null,
          'js' => ['js/yii.activeForm.min.js'],
        ],
        'yii\grid\GridViewAsset' => [
          'sourcePath' => null,
          'js' => ['js/yii.gridView.min.js'],
        ],
        'yii\web\YiiAsset' => [
          'sourcePath' => null,
          'js' => ['js/yii.min.js'],
        ],
        'yii\widgets\PjaxAsset' => [
          'sourcePath' => null,
          'js' => ['js/jquery.pjax.min.js'],
        ],
        'yii\web\JqueryAsset' => [
          'sourcePath' => null,
          'js' => ['js/jquery.min.js'],
        ],
        'yii\bootstrap\BootstrapPluginAsset' => [
          'sourcePath' => null,
          'js' => [],
        ],
        'yii\bootstrap\BootstrapAsset' => [
          'sourcePath' => null,
          'css' => [],
        ],
        'app\assets\MaterialAsset' => [
          'siteTitle' => '',
          'logoMini' => '/images/logo-small.png',
          'sidebarColor' => 'echoctf',
          'sidebarBackgroundColor' => 'black',
        ],
      ],
    ],
    'view' => [
      'class' => 'app\components\echoCTFView',
      'theme' => [
        'basePath' => '@app/themes/material',
        'baseUrl' => '@web/themes/material',
        'pathMap' => [
          '@app/views' => '@app/themes/material',
          '@app/modules' => '@app/themes/material/modules',
        ],
      ],
    ],
    'request' => [
      'csrfParam' => '_csrf-red',
      // Hard code the domain to avoid parsing HTTP_HOST
      //            'hostInfo'=>'https://echoctf.red',
      'enableCsrfValidation' => true,
      'enableCsrfCookie' => false,
      'csrfCookie' => ['httpOnly' => true],
      'cookieValidationKey' => $cookieValidationKey,
      'parsers' => [
        'application/json' => 'yii\web\JsonParser',
      ]
    ],
    'sys' => [
      'class' => 'app\components\Sysconfig',
    ],
    'response' => [
      'on beforeSend' => function ($e) {
        $csp_header = Yii::$app->sys->offense_csp_header;
        $csp = Yii::$app->sys->offense_csp;
        if ($csp && $csp_header) {
          $e->sender->headers->set($csp_header, str_replace('{host}', Yii::$app->request->hostName, $csp));
        }
      },
    ],
    'counters' => [
      'class' => 'app\components\Counters',
    ],
    'DisabledRoute' => [
      'class' => 'app\components\DisabledRoute',
    ],
    'cache' => $cache,
    'session' => [
      'class' => 'app\components\Session',
      'name' => 'red',
      'timeout' => 3600 * 12,
      'cookieParams' => [
        'secure' => YII_ENV_DEV ? false : true,
        'sameSite' => 'Lax',
        'lifetime' => 3600 * 12,
        'httpOnly' => true
      ],
    ],
    'user' => [
      //'class' => '\app\components\User',
      'identityClass' => '\app\models\Player',
      'enableAutoLogin' => true,
      'identityCookie' => [
        'name' => '_identity-red',
        'secure' => YII_ENV_DEV ? false : true,
        'httpOnly' => true,
        'sameSite' => 'Strict'
      ],
    ],
    'errorHandler' => [
      'errorAction' => 'site/error',
    ],
    'mailer' => [
      'class' => 'app\components\Mailer',
      'transport' => [
        'dsn' => 'native://default',
      ],
    ],
    'log' => [
      'traceLevel' => YII_DEBUG ? 3 : 0,
      'targets' => [
        [
          'class' => 'yii\log\FileTarget',
          'levels' => ['error'],
          'except' => ['yii\web\HttpException:404'],
        ],
        //[
        //  'class' => 'yii\log\FileTarget',
        //  'logFile' => '@runtime/logs/profile.log',
        //  'logVars' => [],
        //  'levels' => ['profile'],
        //  'categories' => ['yii\db\Command::query'],
        //  'prefix' => function($message) {
        //      return '';
        //  }
        //]
      ],

    ],
    'db' => $db,
    'urlManager' => [
      'enablePrettyUrl' => true,
      'enableStrictParsing' => true, // only rule urls are valid
      'showScriptName' => false,
      'rules' => [
        // app/controllers/SiteController.php
        '' => 'site/index',
        '/' => 'site/index',
      ],
    ],
  ],
  'params' => $params,
  'on beforeRequest' => function ($event) {
    if (\Yii::$app->sys->trusted_proxies !== false) {
      $header = \Yii::$app->sys->proxy_ip_header ?: 'X-Forwarded-For';
      \Yii::$app->request->trustedHosts = array_fill_keys(array_map('trim', explode(',', \Yii::$app->sys->trusted_proxies)), [$header]);
      \Yii::$app->request->ipHeaders = [$header];
      \Yii::$app->request->secureHeaders = array_unique(array_merge(\Yii::$app->request->secureHeaders, [$header]));
    }
    if (\Yii::$app->sys->force_https_urls !== false) {
      $_SERVER['HTTPS'] = 'on';
    }
    if (\Yii::$app->sys->maintenance === true) {
      if (Yii::$app->user->isGuest || !Yii::$app->user->identity->isAdmin) {
        Yii::$app->catchAll = ['site/maintenance'];
      }
    }
  },
  'on afterRequest' => function () {
    try {
      if (!Yii::$app->user->isGuest) {
        $uid = \Yii::$app->user->id;
        header("X-Player-Uid: $uid");
        \Yii::$app->cache->memcache->setMulti([
          "last_seen:" . $uid => time(),
          "player_frontend_ip:" . $uid => \Yii::$app->request->userIp
        ]);
        \Yii::$app->cache->memcache->setMulti([
          "online:" . $uid => time(),
          "player_session:" . $uid => \Yii::$app->session->id
        ],  intval(\Yii::$app->sys->online_timeout));
        if (\Yii::$app->cache->memcache->add("last_seen_flush:" . $uid, 1, intval(\Yii::$app->sys->online_timeout))) {
          \Yii::$app->db->createCommand()->update('player_last', ['on_pui' => new \yii\db\Expression('NOW()')], ['id' => $uid])->execute();
        }
        return;
      }
    } catch (\Throwable $e) {
    }
  },
];

/*
if (YII_ENV_DEV) {
  $config['bootstrap'][] = 'debug';
  $config['modules']['debug'] = [
    'class' => 'yii\debug\Module',
    //        'allowedIPs' => ['127.0.0.1', '::1'],
  ];

  $config['bootstrap'][] = 'gii';
  $config['modules']['gii'] = [
    'class' => 'yii\gii\Module',
    //        'allowedIPs' => ['127.0.0.1', '::1'],
  ];
}
*/
return $config;
