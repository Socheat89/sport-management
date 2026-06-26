<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/app/models/Setting.php';

$setting = new Setting();

$allSettings = $setting->getAllKV();

echo "All settings:\n";
foreach ($allSettings as $s) {
    echo $s['name'] . ' = ' . $s['value'] . "\n";
}
?>