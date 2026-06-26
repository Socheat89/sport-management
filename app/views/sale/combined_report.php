<?php include __DIR__ . '/../header.php'; ?>

<?php
$exchangeRate = 4000;
if (class_exists('Setting')) {
    $settingModel = new Setting();
    $er = $settingModel->getValue('exchange_rate');
    if ($er) $exchangeRate = (int)$er;
}
?>

<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <h1 class="text-2xl font-bold"><?php echo __('Combined Sales Report'); ?></h1>
    <p class="text-sm text-gray-600"><?php echo __('View aggregated sales by product and the detailed transactions list. Use the filters and click Print to print this report.'); ?></p>
</div>

<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <form method="GET" action="?action=sales_report_full" class="flex gap-4 items-end">
        <input type="hidden" name="action" value="sales_report_full">
        <div>
            <label class="block text-sm text-gray-700 mb-1"><?php echo __('Start Date'); ?></label>
            <input type="date" name="start" value="<?php echo htmlspecialchars($start ?? ''); ?>" class="px-3 py-2 border rounded" />
        </div>
        <div>
            <label class="block text-sm text-gray-700 mb-1"><?php echo __('End Date'); ?></label>
            <input type="date" name="end" value="<?php echo htmlspecialchars($end ?? ''); ?>" class="px-3 py-2 border rounded" />
        </div>
        <div>
            <label class="block text-sm text-gray-700 mb-1"><?php echo __('Seller'); ?></label>
            <select name="seller" class="px-3 py-2 border rounded">
                <option value=""><?php echo __('All Sellers'); ?></option>
                <?php foreach ($sellers as $s): ?>
                    <option value="<?php echo htmlspecialchars($s); ?>" <?php echo (isset($seller) && $seller == $s) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded"><?php echo __('Filter'); ?></button>
          
            <button type="button" onclick="printReceipt80()" class="ml-2 bg-gray-800 text-white px-4 py-2 rounded"><?php echo __('Print Receipt'); ?></button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white p-6 rounded-xl shadow-lg">
        <h2 class="text-lg font-semibold mb-4"><?php echo __('Sales Summary (by product)'); ?></h2>
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="px-4 py-2 text-left"><?php echo __('Product'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Price'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Sold Qty'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Sales'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($aggregates)): ?>
                        <tr><td colspan="4" class="px-4 py-4 text-center text-gray-500"><?php echo __('No sales in the selected period.'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($aggregates as $a): ?>
                            <tr class="border-b">
                                <td class="px-4 py-2"><?php echo htmlspecialchars($a['product_name']); ?></td>
                                <td class="px-4 py-2">៛ <?php echo number_format(round(($a['price'] ?? 0) * $exchangeRate / 100) * 100, 0); ?></td>
                                <td class="px-4 py-2">
                                    <?php
                                        // Show hours for table sales (labels created in controller use 'Table:' prefix)
                                        $sold = $a['sold_qty'] ?? 0;
                                        if (is_string($a['product_id']) && strpos((string)$a['product_id'], 'T') === 0) {
                                            // show hours with 2 decimals
                                            echo rtrim(rtrim(number_format($sold, 2, '.', ''), '0'), '.');
                                            echo ' h';
                                        } else {
                                            // show integer pieces for products
                                            // if sold is non-integer (shouldn't for products) display as integer
                                            echo intval($sold);
                                        }
                                    ?>
                                </td>
                                <td class="px-4 py-2">៛ <?php echo number_format(round(($a['sales_total'] ?? 0) * $exchangeRate / 100) * 100, 0); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="bg-gray-100 font-bold">
                        <td class="px-4 py-2 text-right" colspan="2"><?php echo __('Total'); ?></td>
                        <td class="px-4 py-2"><?php echo intval($totalQty); ?></td>
                        <td class="px-4 py-2">៛ <?php echo number_format(round($totalSales * $exchangeRate / 100) * 100, 0); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-lg">
        <h2 class="text-lg font-semibold mb-4"><?php echo __('Detailed Transactions'); ?></h2>
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto text-sm">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="px-4 py-2 text-left"><?php echo __('Date'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Product'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Qty'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Price'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Seller'); ?></th>
                        <th class="px-4 py-2 text-left"><?php echo __('Table'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500"><?php echo __('No transactions found.'); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr class="border-b">
                                <td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($t['date'])); ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($t['product_name'] ?? 'Unknown'); ?></td>
                                        <td class="px-4 py-2">
                                            <?php
                                                // If this transaction is a table sale, show hours with up to 2 decimals and 'h'
                                                if (!empty($t['is_table_sale'])) {
                                                    $q = floatval($t['quantity']);
                                                    // trim trailing zeros
                                                    $s = rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.');
                                                    echo $s . ' h';
                                                } else {
                                                    echo intval($t['quantity']);
                                                }
                                            ?>
                                        </td>
                                <td class="px-4 py-2">៛ <?php echo number_format(round(($t['price'] ?? 0) * $exchangeRate / 100) * 100, 0); ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($t['seller_name'] ?? ''); ?></td>
                                <td class="px-4 py-2"><?php echo htmlspecialchars($t['table_id'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Shift Sales Summary -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <h2 class="text-lg font-semibold mb-4"><?php echo __('Shift Sales Summary'); ?></h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-100">
                    <th class="px-4 py-2 text-left"><?php echo __('Shift Name'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Start Time'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('End Time'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Status'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Total Sales'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Number of Sales'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shiftTotals as $shiftTotal): ?>
                    <tr class="border-b">
                        <td class="px-4 py-2"><?php echo htmlspecialchars($shiftTotal['shift']['name']); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($shiftTotal['shift']['start_time']); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($shiftTotal['shift']['end_time']); ?></td>
                        <td class="px-4 py-2"><?php echo $shiftTotal['shift']['is_active'] ? 'Active' : 'Inactive'; ?></td>
                        <td class="px-4 py-2">៛ <?php echo number_format(round($shiftTotal['total_sales'] * $exchangeRate / 100) * 100, 0); ?></td>
                        <td class="px-4 py-2"><?php echo $shiftTotal['sales_count']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Receipt (80mm) block -->
<div id="receipt-80mm" style="display:none;">
    <style>
        /* Receipt print styles for 80mm paper */
        @media print {
            @page { size: 80mm auto; margin: 5mm; }
        }
        .receipt-80mm { width: 80mm; font-family: 'monospace', Arial, sans-serif; font-size: 12px; color: #000; }
        .receipt-80mm .center { text-align: center; }
        .receipt-80mm .bold { font-weight: 700; }
        .receipt-80mm .small { font-size: 11px; }
        .receipt-80mm .row { display:flex; justify-content:space-between; }
        .receipt-80mm .divider { border-top:1px dashed #000; margin:6px 0; }
        .receipt-80mm table { width:100%; border-collapse: collapse; }
        .receipt-80mm td { padding:2px 0; }
        .receipt-80mm .right { text-align: right; }
    </style>

    <div class="receipt-80mm">
        <div class="center bold"><?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management'); ?></div>
        <div class="center small"><?php echo htmlspecialchars($_SESSION['site_address'] ?? ''); ?></div>
        <div class="center small">Tel: <?php echo htmlspecialchars($_SESSION['site_phone'] ?? ''); ?></div>
        <div class="divider"></div>

        <div class="small"><?php echo __('Report'); ?>: <?php echo __('Combined Sales Report'); ?></div>
        <div class="small"><?php echo __('Period'); ?>: <?php echo htmlspecialchars($start ?? '') . ' - ' . htmlspecialchars($end ?? ''); ?></div>
        <div class="small"><?php echo __('Generated'); ?>: <?php echo date('d-m-Y g:i A'); ?></div>
        <div class="divider"></div>

        <div class="bold"><?php echo __('Summary'); ?></div>
        <table>
            <?php if (!empty($aggregates)): ?>
                <?php foreach ($aggregates as $a): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($a['product_name']); ?></td>
                        <td class="right">
                            <?php
                                if (is_string($a['product_id']) && strpos((string)$a['product_id'], 'T') === 0) {
                                    $sold = floatval($a['sold_qty']);
                                    $s = rtrim(rtrim(number_format($sold, 2, '.', ''), '0'), '.');
                                    echo $s . ' h';
                                } else {
                                    echo intval($a['sold_qty']);
                                }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td class="small"><?php echo __('No sales in the selected period.'); ?></td></tr>
            <?php endif; ?>
        </table>

        <div class="divider"></div>
        <div class="row small"><div><?php echo __('Total Items Sold'); ?></div><div class="right"><?php echo intval($totalQty); ?></div></div>
        <div class="row small"><div><?php echo __('Total Sales Value'); ?></div><div class="right">៛ <?php echo number_format(round($totalSales * $exchangeRate / 100) * 100, 0); ?></div></div>

        <div class="divider"></div>
        <div class="center small"><?php echo __('Thank you for your business!'); ?></div>
    </div>
</div>

<script>
    function printReceipt80() {
        var content = document.getElementById('receipt-80mm').innerHTML;
        var w = window.open('', '_blank', 'width=400,height=600');
        if (!w) { alert('Popup blocked. Please allow popups to print the receipt.'); return; }
        w.document.open();
        w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Receipt</title>');
        w.document.write('</head><body onload="setTimeout(function(){ window.print(); },300);">');
        w.document.write(content);
        w.document.write('</body></html>');
        w.document.close();
    }
</script>

<?php include __DIR__ . '/../footer.php'; ?>
