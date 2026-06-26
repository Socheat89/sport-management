<?php
require_once 'config/db.php';
require_once 'app/models/GameTable.php';
require_once 'app/models/SportsShift.php';

$tableModel = new GameTable();
$shiftModel = new SportsShift();

// Simulate session
$_SESSION['schedule_session'] = [
    'shift_id' => 1, // assume shift 1
];

$shiftId = intval($_SESSION['schedule_session']['shift_id']);
$tables = $tableModel->getTablesByShift($shiftId);
echo "Tables by shift $shiftId: " . count($tables) . PHP_EOL;

if (empty($tables)) {
    $tables = $tableModel->getAll();
    echo "Fallback to all tables: " . count($tables) . PHP_EOL;
}

echo "Final tables count: " . count($tables) . PHP_EOL;
?>