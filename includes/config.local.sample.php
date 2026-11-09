<?php
/**
 * Copy this file to config.local.php and change only what differs from the defaults
 * in config.php. config.local.php is ignored by version control.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'portfolio_db',
        'user' => 'root',
        'pass' => '',            // XAMPP default is an empty password
    ],
    'app' => [
        'debug' => false,
    ],
];
