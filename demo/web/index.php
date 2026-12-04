<?php

// Demo: php -S localhost:8092 -t demo/web
defined('YII_DEBUG') or define('YII_DEBUG', true);

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';

$root = dirname(__DIR__, 2);
is_dir(__DIR__ . '/assets') or mkdir(__DIR__ . '/assets');

new yii\web\Application([
    'id' => 'yahe-demo',
    'basePath' => dirname(__DIR__),
    'vendorPath' => "$root/vendor",
    'language' => $_GET['lang'] ?? 'de-CH',
    'aliases' => [
        '@bower' => "$root/vendor/bower-asset",
        '@npm' => "$root/vendor/npm-asset",
    ],
    'container' => [
        'definitions' => [
            sandritsch91\yii2\yahe\Yahe::class => [
                'defaultClientOptions' => ['toolbarSticky' => true, 'heightMax' => 400],
            ],
        ],
    ],
    'components' => [
        'request' => ['cookieValidationKey' => 'yahe-demo'],
        'assetManager' => ['forceCopy' => true, 'basePath' => __DIR__ . '/assets', 'baseUrl' => '/assets'],
    ],
]);

echo Yii::$app->view->renderFile(dirname(__DIR__) . '/views/index.php');
