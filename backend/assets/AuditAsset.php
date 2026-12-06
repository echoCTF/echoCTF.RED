<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * asciinema-player 3.19.0 (Apache-2.0, see web/js/asciinema-player.LICENSE) for the audit session replay.
 * The player instantiates WebAssembly, so the moderator CSP needs 'wasm-unsafe-eval' in script-src.
 */
class AuditAsset extends AssetBundle
{
  public $basePath = '@webroot';
  public $baseUrl = '@web';
  public $css = [
    'css/asciinema-player.css',
  ];
  public $js = [
    'js/asciinema-player.min.js',
    'js/audit.js',
  ];
  public $depends = [
    'app\assets\AppAsset',
  ];
}
