<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/models/Database.php';

$result = ['ok' => false];
try {
    $db = Database::getInstance()->getConnection();
    if ($db->connect_error) {
        $result['connected'] = false;
        $result['connect_error'] = $db->connect_error;
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    $result['connected'] = true;
    // current user and database
    $r = $db->query("SELECT DATABASE() as db");
    $result['database'] = ($r && ($row = $r->fetch_assoc())) ? $row['db'] : null;
    $r2 = $db->query("SELECT CURRENT_USER() as user");
    $result['db_user'] = ($r2 && ($row2 = $r2->fetch_assoc())) ? $row2['user'] : null;

    // Try to create app_kv
    $createSql = "CREATE TABLE IF NOT EXISTS `app_kv` (
        `name` VARCHAR(100) NOT NULL PRIMARY KEY,
        `value` TEXT DEFAULT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $okCreate = $db->query($createSql);
    $result['create_ok'] = (bool)$okCreate;
    $result['create_error'] = $db->error;
    $result['create_errno'] = $db->errno;

    // Try an INSERT (test write)
    $testVal = isset($_GET['val']) ? $_GET['val'] : '4008';
    $nameEsc = $db->real_escape_string('exchange_rate');
    $valEsc = $db->real_escape_string($testVal);
    $q = "INSERT INTO app_kv (`name`,`value`) VALUES ('".$nameEsc."','".$valEsc."') ON DUPLICATE KEY UPDATE value = VALUES(value)";
    $okIns = $db->query($q);
    $result['insert_ok'] = (bool)$okIns;
    $result['insert_error'] = $db->error;
    $result['insert_errno'] = $db->errno;
    $result['affected_rows'] = $db->affected_rows;

    // Read back
    $res = $db->query("SELECT * FROM app_kv WHERE name='exchange_rate' LIMIT 1");
    $rows = [];
    if ($res) {
        while ($rrow = $res->fetch_assoc()) { $rows[] = $rrow; }
    }
    $result['rows'] = $rows;

    // Show table list like
    $tbl = $db->query("SHOW TABLES LIKE 'app_kv'");
    $trows = [];
    if ($tbl) { while ($t = $tbl->fetch_row()) { $trows[] = $t; } }
    $result['tables_like_app_kv'] = $trows;

    $result['ok'] = true;
} catch (Throwable $e) {
    $result['exception'] = $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT);
