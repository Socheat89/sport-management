<?php
require_once __DIR__ . '/config/db.php';

$stmt = $pdo->query('SELECT id, name, start_time, end_time FROM sports_shifts ORDER BY id');
$shifts = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Sports Shifts:\n";
foreach ($shifts as $shift) {
    echo 'ID: ' . $shift['id'] . ', Name: ' . $shift['name'] . ', Time: ' . $shift['start_time'] . ' - ' . $shift['end_time'] . "\n";
}
?>