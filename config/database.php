<?php

$config = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'db_chatbot_nlp',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
];

$local = __DIR__ . '/database.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_merge($config, $override);
    }
}

return $config;
