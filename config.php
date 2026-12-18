<?php
// Configuration via environment variables, with local defaults.
return [
    'db' => [
        'host' => getenv('TAXMS_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('TAXMS_DB_PORT') ?: '5432',
        'name' => getenv('TAXMS_DB_NAME') ?: 'taxms',
        'user' => getenv('TAXMS_DB_USER') ?: 'postgres',
        'pass' => getenv('TAXMS_DB_PASS') ?: '',
    ],
];
