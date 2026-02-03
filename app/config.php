<?php

// Always use Asia/Manila as default timezone
date_default_timezone_set('Asia/Manila');

// Load security helpers & headers (session, CSP, etc.)
require_once __DIR__ . '/helpers/security.php';

// Load authentication middleware
require_once __DIR__ . '/middleware/auth.php';

// 1. Detect environment

$isLocal = ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1');

// 2. Error reporting & display

if ($isLocal) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);
}

// 3. Custom error log setup

$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true); // create folder if not exists
}
ini_set('log_errors', 1);
ini_set('error_log', $logDir . '/php-errors.log');

// Custom error handler to include timestamp, script, and IP
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    $date = date("Y-m-d H:i:s");
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $file = basename($errfile);
    $message = "[$date] [$ip] Error $errno in $file on line $errline: $errstr" . PHP_EOL;
    error_log($message, 3, __DIR__ . '/../logs/php-errors.log'); // append to log file

    global $isLocal;
    if ($isLocal) {
        echo "<pre>$message</pre>"; // show in browser on localhost
    }
});


// 4. Database credentials

if ($isLocal) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'payroll_db');
} else {
    define('DB_HOST', 'prod_db_host');
    define('DB_USER', 'prod_db_user');
    define('DB_PASS', 'prod_db_pass');
    define('DB_NAME', 'prod_payroll_db');
}


// 5. Create DB connection

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    if ($isLocal) {
        die("Database connection failed: " . $conn->connect_error);
    } else {
        die("Database connection failed."); // generic message for production
    }
}

// Set charset
$conn->set_charset("utf8mb4");

?>
