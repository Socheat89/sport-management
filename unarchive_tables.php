<?php
require_once 'config/db.php';
require_once 'app/models/Database.php';
$db = Database::getInstance()->getConnection();
$db->query('UPDATE game_tables SET is_archived = 0');
echo 'Unarchived all tables.' . PHP_EOL;
?>