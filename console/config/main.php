<?php

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/params.php'
);
$db = array_merge(require(__DIR__ . '/../../common/config/db-local.php'));
return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'console\controllers',
    // 'aliases' => [
    //     '@bower' => '@vendor/bower-asset',
    //     '@npm'   => '@vendor/npm-asset',
    // ],
   'controllerMap' => [
        'fixture' => [
            'class' => \yii\console\controllers\FixtureController::class,
            'namespace' => 'common\fixtures',
          ],
    ],
    'components' => [
        'db' => $db,
        // 'log' => [
        //     'targets' => [
        //         [
        //             'class' => \yii\log\FileTarget::class,
        //             'levels' => ['error', 'warning'],
        //         ],
        //     ],
        // ],
        'log' => [
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning', 'info'],
                    'logFile' => '@runtime/logs/metal_price.log',
                    'logVars' => [],
                    'categories' => ['console\controllers\MetalPriceController::*'],
                ],
        ],
    ],
    ],
    'params' => $params,
];
