<?php

$sMetadataVersion = '2.1';

$aModule = [
    'id'          => 'stocksourceevents',
    'title'       => 'Stock Source Events',
    'description' => 'Sendet Bestandsaenderungen aus dem Source-Shop an die Stock-API.',
    'version'     => '0.1.0',
    'author'      => 'Ratsugo',
    'extend'      => [
        'oxarticle' => 'ratsugo/stocksourceevents/Application/Model/stocksourceevents_article',
    ],
    'files'       => [
        'stocksourceevents_stockeventpublisher' => 'ratsugo/stocksourceevents/Core/stocksourceevents_stockeventpublisher.php',
    ],
    'settings'    => [
        ['group' => 'main', 'name' => 'blStockEventsEnabled', 'type' => 'bool', 'value' => false],
        ['group' => 'main', 'name' => 'sStockEventApiUrl', 'type' => 'str', 'value' => 'http://stock-api.local/?ac=stock_event'],
        ['group' => 'main', 'name' => 'sStockEventApiKey', 'type' => 'str', 'value' => ''],
        ['group' => 'main', 'name' => 'sStockEventHmacSecret', 'type' => 'str', 'value' => ''],
        ['group' => 'main', 'name' => 'iStockEventTimeout', 'type' => 'num', 'value' => 8],
    ],
];
