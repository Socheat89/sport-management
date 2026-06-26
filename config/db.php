<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sport_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// define('DB_HOST', 'sql306.infinityfree.com');
// define('DB_NAME', 'if0_39447087_sport_management');
// define('DB_USER', 'if0_39447087');
// define('DB_PASS', 'kasp2025');
// define('DB_CHARSET', 'utf8mb4');

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('DB connection failed: '.$e->getMessage());
}
?>