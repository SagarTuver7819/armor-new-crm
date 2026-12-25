<?php
// Private settings. Never commit this file: copy config.example.php to config.php on each machine.
return [
    'id_encrypt_key' => 'CHANGE-ME-to-a-long-random-string',
    'local' => [
        'site_url' => 'http://localhost/armor-crm-original/',
        'db_host'  => 'localhost',
        'db_user'  => 'root',
        'db_pass'  => '',
        'db_name'  => 'armor_crm_original',
    ],
    'live' => [
        'site_url' => 'https://example.com/',
        'db_host'  => 'localhost',
        'db_user'  => '',
        'db_pass'  => '',
        'db_name'  => '',
    ],
];
