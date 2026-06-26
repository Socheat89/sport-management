<?php
require_once 'config/db.php';
require_once 'app/models/Database.php';

$db = Database::getInstance()->getConnection();

// Add sample tables
for ($i = 1; $i <= 9; $i++) {
    $sql = "INSERT INTO game_tables (sport_type, name, table_number, status) VALUES ('football', 'Table $i', $i, 'available')";
    $db->query($sql);
}

echo "Added 9 sample tables.\n";
?>