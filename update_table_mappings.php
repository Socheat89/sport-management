<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/app/models/Setting.php';

$setting = new Setting();

// Update table type mappings
// Remove 3 and 9 from small
$smallNumbers = '1,2,4,5,6,7,8,10';
$setting->setValue('table_type_small_numbers', $smallNumbers);

// Add 3 to big_front
$bigFrontNumbers = '3,16,17,18,19,20';
$setting->setValue('table_type_big_front_numbers', $bigFrontNumbers);

// Add 9 to big_back
$bigBackNumbers = '9,11,12,13,14,15';
$setting->setValue('table_type_big_back_numbers', $bigBackNumbers);

echo "Table type mappings updated successfully!\n";
echo "Small tables: $smallNumbers\n";
echo "Big front tables: $bigFrontNumbers\n";
echo "Big back tables: $bigBackNumbers\n";
?>