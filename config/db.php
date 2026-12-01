<?php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'sport_management');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

//   define('DB_HOST', 'sql306.infinityfree.com');
//   define('DB_NAME', 'if0_39447087_sport_management');
//   define('DB_USER', 'if0_39447087');
//  define('DB_PASS', 'kasp2025');
//   define('DB_CHARSET', 'utf8mb4');

//   define('DB_HOST', 'sql306.infinityfree.com');
//   define('DB_NAME', 'if0_39447087_demo_sport');
//   define('DB_USER', 'if0_39447087');
//  define('DB_PASS', 'kasp2025');
//   define('DB_CHARSET', 'utf8mb4');

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
];

$dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('DB connection failed: ' . $e->getMessage());
}
