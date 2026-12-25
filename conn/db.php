<?php

//session_start();
error_reporting(E_ALL);

// Application
define('APP_NAME', 'Armor CRM');
define('BASE_PATH', dirname(__DIR__));

// Brand colors (same as Armor ERP)
define('APP_PRIMARY_COLOR', '#e31c23');
define('APP_SECONDARY_COLOR', '#c4161c');

// Check if running on localhost / local environment
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = in_array($httpHost, ['localhost', '127.0.0.1', '::1']) || strpos($httpHost, 'localhost:') === 0;

if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    die('Configuration missing: copy conn/config.example.php to conn/config.php and fill it in.');
}
$appConfig = require __DIR__ . '/config.php';
$envConfig = $appConfig[$isLocal ? 'local' : 'live'];

define('ID_ENCRYPT_KEY', $appConfig['id_encrypt_key']);
define('SITE_URL', $envConfig['site_url']);
define('DB_HOST', $envConfig['db_host']);
define('DB_USER', $envConfig['db_user']);
define('DB_PASS', $envConfig['db_pass']);
define('DB_DATABASE', $envConfig['db_name']);
unset($appConfig, $envConfig);

$conn = mysqli_connect(
    DB_HOST,
    DB_USER,
    DB_PASS,
    DB_DATABASE
);

if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    http_response_code(500);
    die("Database connection failed.");
}
mysqli_set_charset($conn, "utf8mb4");
