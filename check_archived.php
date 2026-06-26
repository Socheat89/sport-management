<?php
require_once 'config/db.php';
require_once 'app/models/Database.php';

$db = Database::getInstance()->getConnection();
$result = $db->query("SELECT id, name, is_archived FROM game_tables");
$rows = $result->fetch_all(MYSQLI_ASSOC);
echo "Total tables: " . count($rows) . PHP_EOL;
foreach ($rows as $row) {
    echo "ID: {$row['id']}, Name: {$row['name']}, Archived: {$row['is_archived']}" . PHP_EOL;
}
?>