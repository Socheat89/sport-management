<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/app/models/Setting.php';

$setting = new Setting();

echo "Table Prices:\n";
$types = ['small', 'big_back', 'big_front'];
$days = ['normal', 'weekend'];
$shifts = ['morning', 'afternoon', 'night'];

foreach ($types as $type) {
    foreach ($days as $day) {
        foreach ($shifts as $shift) {
            $key = 'table_price_' . $type . '_' . $day . '_' . $shift;
            $price = $setting->getValue($key);
            echo $key . ': ' . ($price ?: 'NOT SET') . "\n";
        }
    }
}

echo "\nShift Prices:\n";
for ($i = 1; $i <= 10; $i++) {
    $shiftPrice = $setting->getValue('shift_price_' . $i);
    if ($shiftPrice) {
        echo 'shift_price_' . $i . ': $' . $shiftPrice . "\n";
    }
}
?>