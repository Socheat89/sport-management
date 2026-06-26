<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/app/models/TableSale.php';

$tableSaleModel = new TableSale();
$sales = $tableSaleModel->getAll();

echo "Recent sales:\n";
for ($i = 0; $i < min(5, count($sales)); $i++) {
    $sale = $sales[$i];
    echo 'ID: ' . $sale['id'] . ', Table: ' . $sale['table_name'] . ', Price/Hour: $' . $sale['price_per_hour'] . ', Total: $' . $sale['total_price'] . ', Day: ' . $sale['day_type'] . ', Shift ID: ' . ($sale['shift_id'] ?: 'NULL') . "\n";
}
?>