<?php
require_once 'config/db.php';
require_once 'app/models/Database.php';
$db = Database::getInstance()->getConnection();
$result = $db->query('DESCRIBE transactions');
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . ' - ' . $row['Type'] . PHP_EOL;
}
?>