<?php
require_once 'config/db.php';
require_once 'app/models/Database.php';
$db = Database::getInstance()->getConnection();
$result = $db->query('SHOW COLUMNS FROM game_tables LIKE "shift_type"');
if ($result->num_rows == 0) {
    $db->query('ALTER TABLE game_tables ADD COLUMN shift_type ENUM("morning", "afternoon", "night") DEFAULT NULL');
    echo 'Added shift_type column to game_tables\n';
} else {
    echo 'shift_type column already exists\n';
}
?>