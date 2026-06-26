<?php
// Shift Close Receipt - Dynamic Template
if (!function_exists('__')) {
    function __($key) { return $key; }
}
// This template fetches actual data from the database
require_once __DIR__ . '/../../models/Category.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../models/Setting.php';
require_once __DIR__ . '/../../models/Shift.php';

$categoryModel = new Category();
$productModel = new Product();
$setting = new Setting();
$shiftModel = new Shift();

// Get filter date from GET parameter or use today's date
$filterDate = isset($_GET['filter_date']) ? $_GET['filter_date'] : date('Y-m-d');

// Fetch the shift closed on the filter date
$shift = null;
$db = Database::getInstance()->getConnection();
$shiftQuery = $db->prepare("SELECT * FROM shifts WHERE DATE(closed_at) = ? ORDER BY closed_at DESC LIMIT 1");
if ($shiftQuery) {
    $shiftQuery->bind_param('s', $filterDate);
    $shiftQuery->execute();
    $result = $shiftQuery->get_result();
    $shift = $result->fetch_assoc();
    $shiftQuery->close();
}

// Calculate sales by product (from stock)
$salesByProduct = [];
foreach ($transactions as $trans) {
    $productName = $trans['product_name'] ?? 'Unknown Product';
    $amount = $trans['price'] * $trans['quantity'];
    if (!isset($salesByProduct[$productName])) {
        $salesByProduct[$productName] = 0;
    }
    $salesByProduct[$productName] += $amount;
}

// Calculate total hours played
$totalHoursPlayed = 0;
if (!is_iterable($tableSales)) { $tableSales = []; }
foreach ($tableSales as $sale) {
    $totalHoursPlayed += $sale['duration_minutes'] / 60;
}

// Total POS sales
$totalPosSales = array_sum($salesByProduct);

$tableDiscount = 0;
// Calculate total table sales: group by table and sum per-table totals.
// This ensures if a table has multiple sale records it is summed correctly per table
// and avoids adding discounts back into the gross total (discounts are already
// applied to `total_price` when inserted).
$tableTotalsById = [];
foreach ($tableSales as $sale) {
    $tableId = $sale['table_id'] ?? ($sale['id'] ?? null);
    $amount = floatval($sale['total_price'] ?? 0);
    if ($tableId === null || $tableId === '') {
        $tableTotalsById['_misc'] = ($tableTotalsById['_misc'] ?? 0) + $amount;
    } else {
        $tableTotalsById[$tableId] = ($tableTotalsById[$tableId] ?? 0) + $amount;
    }
    // accumulate any discount fields if present (kept for reporting)
    $tableDiscount += floatval($sale['discount'] ?? 0);
}

$totalTableSales = array_sum($tableTotalsById);

$discount = $tableDiscount;
$vat = 0;
$posNetSale = $totalPosSales;
$grandTotalGenerated = $posNetSale + $totalTableSales; // tableSales are already net
$netSale = $grandTotalGenerated; // simplified as table_sales are net price already

$siteName = $setting->getValue('site_name') ?? 'Sport Management';
$shopAddress = $setting->getValue('shop_address') ?? 'ទីតាំងហាង៖ ក្លឹបកីឡាសប្បាយចិត្ត(Happy sport), សង្កាត់ចោមចៅ,ភ្នំពេញ';
$shopPhone = $setting->getValue('shop_phone') ?? '+855 12 345 678';
$exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shift Close Receipt</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Kantumruy Pro Font for Khmer text -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;700&display=swap" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;700&display=swap');

        /* Kantumruy Pro fallback */
        @font-face {
            font-family: 'TikTok Sans';
            src: url('https://lf16-tiktok-web.ttwstatic.com/obj/tiktok-web/tiktok/web/node/_next/static/fonts/TikTokDisplayFont-Bold.woff2') format('woff2'),
                 url('https://lf16-tiktok-web.ttwstatic.com/obj/tiktok-web/tiktok/web/node/_next/static/fonts/TikTokDisplayFont-Bold.woff') format('woff');
            font-weight: 700;
            font-style: normal;
            font-display: swap; 
        }

        /* Khmer font styling */
        .khmer-text, [lang="km"], :lang(km) {
            font-family: 'Kantumruy Pro', 'Noto Sans Khmer', serif !important;
        }

        /* Auto-detect Khmer text using Unicode ranges */
        span:not(.amount):not(.cash-input):not(th):not(.section-title),
        div:not(.amount):not(.cash-input):not(.section-title),
        td:not(.amount):not(.cash-input),
        p:not(.amount):not(.cash-input) {
            font-family: 'Kantumruy Pro', 'Noto Sans Khmer', 'TikTok Sans', 'Noto Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    </style>
    <style>
        body {
            font-family: 'Inter', 'TikTok Sans', 'Noto Sans', 'Segoe UI', sans-serif;
            font-size: 14px;
            line-height: 1.3;
            color: #1a1a1b;
            background: linear-gradient(135deg, #f8faff 0%, #eef2f7 100%);
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: row;
            justify-content: center;
            align-items: flex-start;
            gap: 25px;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* Modern Dashboard Layout */
        .side-panel {
            flex: 0 0 280px;
            position: sticky;
            top: 20px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .modern-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.18);
            padding: 20px;
            overflow: hidden;
        }

        .card-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #1e293b;
        }

        .modern-input {
            width: 100%;
            padding: 8px 12px;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.2s;
            outline: none;
        }

        .modern-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .modern-btn {
            border: none;
            border-radius: 10px;
            padding: 10px 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-danger {
            background: #fff;
            color: #ef4444;
            border: 1.5px solid #fee2e2;
        }

        .btn-danger:hover {
            background: #fef2f2;
            border-color: #ef4444;
        }
        .receipt-container {
            background-color: #fff;
            width: 72mm;
            padding: 2mm 5mm;
            border: none;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            margin-bottom: 25mm;
            border-radius: 2px;
            position: relative;
        }
        .receipt-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 2mm;
            margin-bottom: 2mm;
        }
        .title {
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            margin: 3mm 0;
            letter-spacing: 0.5px;
        }
        .shop-address {
            font-size: 12px;
            color: black;
            font-weight: bold;
            margin: 2px 0;
            font-weight: 800;
        }
        .shop-phone {
            font-size: 11px;
            color: black;
            margin: 1px 0;
            text-align: center;
            font-weight: 800;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 3mm 0;
            font-size: 13px;
            color: #000;
            font-family: 'TikTok Sans', 'Noto Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        th, td {
            padding: 5px 6px;
            border: 1px solid #000;
            font-weight: normal;
        }
        th {
            background: #f8f8f8;
            text-align: left;
            font-weight: bold;
            font-size: 12px;
        }
        .subheader th {
            background: #e9e9e9;
            text-align: center;
            font-weight: bold;
            font-size: 13px;
        }
        th.amount, td.amount, .cash-input.amount-input {
            text-align: right;
            font-family: 'TikTok Sans', 'Noto Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-weight: 700;
        }
        .cash-input {
            width: 60px;
            border: none;
            border-bottom: 1px solid #000;
            text-align: center;
            font-family: 'TikTok Sans', 'Noto Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            font-weight: 700;
        }
        .section-title {
            font-weight: bold;
            margin-top: 4mm;
            margin-bottom: 2mm;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #000;
            padding-bottom: 1mm;
        }
        .blank-line {
            border-bottom: 1px solid #000;
            margin: 1mm 0;
        }
        .signature-section {
            margin-top: 5mm;
            display: flex;
            justify-content: space-between;
            width: 100%;
        }
        .signature-item {
            flex: 1;
            text-align: center;
            font-size: 12px;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            width: 80%;
            margin: 2mm auto;
            height: 10px;
        }
        .notes-space {
            margin-top: 5mm;
            margin-bottom: 3mm;
            border-top: 1px dashed #666;
            padding-top: 3mm;
            min-height: 40mm;
            font-size: 10px;
            color: #999;
            text-align: center;
            font-weight: 500;
        }

        .filter-section {
            background: #fff;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 15px;
        }

        .print-button-container {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1001;
            display: flex;
            gap: 15px;
        }

        .print-button {
            padding: 14px 28px;
            font-size: 16px;
            border-radius: 50px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            transition: all 0.3s;
        }

        .print-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 25px -5px rgba(16, 185, 129, 0.4);
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
        }

        .badge-info {
            background: #eff6ff;
            color: #1d4ed8;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
        }

        /* Denom Entry styles */
        .denom-group {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .denom-item {
            display: grid;
            grid-template-columns: 1fr 60px;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .denom-label {
            font-size: 12px;
            color: #64748b;
        }
        .entry-totals {
            margin-top: auto;
            border-top: 2px dashed #e2e8f0;
            padding-top: 15px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 13px;
        }
        .total-row.grand {
            font-weight: 800;
            color: #1e293b;
            font-size: 15px;
            margin-top: 5px;
        }
        @media print {
            body {
                padding: 0;
            }
            .receipt-container {
                border: none;
            }
            .print-button-container,
            .side-panel {
                display: none;
            }
        }
    </style>
    <script>
        const exchangeRate = <?php echo $exchangeRate; ?>;
        function calculateCash() {
            // USD
            const usdDenominations = [100, 50, 25, 20, 10, 5, 1];
            let usdTotal = 0;
            const usdRows = document.querySelectorAll('#usd-table tr.denom-row');
            usdRows.forEach((row, index) => {
                const denom = usdDenominations[index];
                const count = parseFloat(row.querySelector('.count-input').value) || 0;
                const amount = denom * count;
                row.querySelector('.amount-input').value = '$' + amount.toFixed(2);
                row.style.display = count > 0 ? '' : 'none';
                usdTotal += amount;
            });
            document.getElementById('usd-total').textContent = '$' + usdTotal.toFixed(2);

            // RIEL
            const rielDenominations = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];
            let rielTotal = 0;
            const rielRows = document.querySelectorAll('#riel-table tr.denom-row');
            rielRows.forEach((row, index) => {
                const denom = rielDenominations[index];
                const count = parseFloat(row.querySelector('.count-input').value) || 0;
                const amount = denom * count;
                row.querySelector('.amount-input').value = '៛' + amount.toFixed(2);
                row.style.display = count > 0 ? '' : 'none';
                rielTotal += amount;
            });
            document.getElementById('riel-total').textContent = '៛' + rielTotal.toFixed(2);

            // Set Cash Count Total (sum of USD and RIEL amounts)
            const cashCountTotal = usdTotal + (rielTotal / exchangeRate);
            const finalVal = '$' + cashCountTotal.toFixed(2);
            if(document.getElementById('cash-count-total-final')) document.getElementById('cash-count-total-final').value = finalVal;
            if(document.getElementById('cash-count-total-reconcile')) document.getElementById('cash-count-total-reconcile').value = finalVal;

            calculateTotalCash();
            calculateCompare();
        }

        function calculateTotalCash() {
            const cashOnHand = parseFloat(document.getElementById('cash-on-hand').value.replace(/[៛$]/g, '')) || 0;
            const el = document.getElementById('cash-count-total-final') || document.getElementById('cash-count-total-reconcile');
            const cashCount = el ? parseFloat(el.value.replace(/[៛$]/g, '')) : 0;
            const cashDraw = parseFloat(document.getElementById('cash-draw').value.replace(/[៛$]/g, '')) || 0;
            const total = cashOnHand + cashCount - cashDraw;
            document.getElementById('total-cash-hand').value = '$' + total.toFixed(2);
            calculateCompare();
        }

        function calculateCompare() {
            const cashSale = parseFloat(document.getElementById('cash-sale').value.replace(/[៛$]/g, '')) || 0;
            const el = document.getElementById('cash-count-total-final') || document.getElementById('cash-count-total-reconcile');
            const cashCount = el ? parseFloat(el.value.replace(/[៛$]/g, '')) : 0;
            if (cashCount === 0) {
                document.getElementById('short-over').value = '$0.00';
            } else {
                const totalCashHand = parseFloat(document.getElementById('total-cash-hand').value.replace(/[៛$]/g, '')) || 0;
                const note = parseFloat(document.getElementById('cash-note').value.replace(/[៛$]/g, '')) || 0;
                const shortOver = totalCashHand - cashSale + note;
                document.getElementById('short-over').value = (shortOver >= 0 ? '$' : '-$') + Math.abs(shortOver).toFixed(2);
            }
        }

        function updateCashCount() {
            // Update USD table
            const usdDenominations = [100, 50, 25, 20, 10, 5, 1];
            let usdTotal = 0;

            usdDenominations.forEach((denom, index) => {
                const countInput = document.getElementById(`usd-${denom}`);
                const count = countInput ? parseFloat(countInput.value) || 0 : 0;
                const amount = denom * count;
                usdTotal += amount;

                // Update table inputs
                const rows = document.querySelectorAll('#usd-table tr.denom-row');
                if (rows[index]) {
                    rows[index].querySelector('.count-input').value = count;
                    rows[index].querySelector('.amount-input').value = '$' + amount.toFixed(2);
                    rows[index].style.display = count > 0 ? '' : 'none';
                }
            });

            // Update RIEL table
            const rielDenominations = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];
            let rielTotal = 0;

            rielDenominations.forEach((denom, index) => {
                const countInput = document.getElementById(`riel-${denom}`);
                const count = countInput ? parseFloat(countInput.value) || 0 : 0;
                const amount = denom * count;
                rielTotal += amount;

                // Update table inputs
                const rows = document.querySelectorAll('#riel-table tr.denom-row');
                if (rows[index]) {
                    rows[index].querySelector('.count-input').value = count;
                    rows[index].querySelector('.amount-input').value = '៛' + amount.toFixed(2);
                    rows[index].style.display = count > 0 ? '' : 'none';
                }
            });

            // Update form totals
            document.getElementById('side-usd-total').textContent = '$' + usdTotal.toFixed(2);
            document.getElementById('side-riel-total').textContent = '៛' + rielTotal.toFixed(2);
            document.getElementById('side-grand-total').textContent = '$' + (usdTotal + (rielTotal / exchangeRate)).toFixed(2);

            // Update table totals
            document.getElementById('usd-total').textContent = '$' + usdTotal.toFixed(2);
            document.getElementById('riel-total').textContent = '៛' + rielTotal.toFixed(2);
            const finalVal = '$' + (usdTotal + (rielTotal / exchangeRate)).toFixed(2);
            if(document.getElementById('cash-count-total-final')) document.getElementById('cash-count-total-final').value = finalVal;
            if(document.getElementById('cash-count-total-reconcile')) document.getElementById('cash-count-total-reconcile').value = finalVal;

            // Recalculate totals
            calculateTotalCash();
        }

        function clearAll() {
            // Clear USD inputs
            const usdDenominations = [100, 50, 25, 20, 10, 5, 1];
            usdDenominations.forEach(denom => {
                document.getElementById(`usd-${denom}`).value = '';
            });

            // Clear RIEL inputs
            const rielDenominations = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];
            rielDenominations.forEach(denom => {
                document.getElementById(`riel-${denom}`).value = '';
            });

            // Clear table inputs
            document.querySelectorAll('#usd-table .count-input').forEach(input => input.value = '');
            document.querySelectorAll('#usd-table .amount-input').forEach(input => input.value = '');
            document.querySelectorAll('#usd-table tr.denom-row').forEach(row => row.style.display = 'none');
            document.querySelectorAll('#riel-table .count-input').forEach(input => input.value = '');
            document.querySelectorAll('#riel-table .amount-input').forEach(input => input.value = '');
            document.querySelectorAll('#riel-table tr.denom-row').forEach(row => row.style.display = 'none');

            // Clear reconciliation inputs
            document.getElementById('cash-on-hand').value = '';
            document.getElementById('cash-draw').value = '';
            document.getElementById('cash-note').value = '';
            // Note input can be left or cleared if needed

            // Reset totals
            document.getElementById('side-usd-total').textContent = '$0.00';
            document.getElementById('side-riel-total').textContent = '៛0.00';
            document.getElementById('side-grand-total').textContent = '$0.00';
            document.getElementById('usd-total').textContent = '$0.00';
            document.getElementById('riel-total').textContent = '៛0.00';
            if(document.getElementById('cash-count-total-final')) document.getElementById('cash-count-total-final').value = '$0.00';
            if(document.getElementById('cash-count-total-reconcile')) document.getElementById('cash-count-total-reconcile').value = '$0.00';
            document.getElementById('total-cash-hand').value = '$0.00';
            document.getElementById('short-over').value = '$0.00';

            // Recalculate totals
            calculateTotalCash();
        }

        function syncFormWithTable() {
            // Sync USD values from table to form
            const usdDenominations = [100, 50, 25, 20, 10, 5, 1];
            const usdRows = document.querySelectorAll('#usd-table tr.denom-row');
            usdRows.forEach((row, index) => {
                const count = parseFloat(row.querySelector('.count-input').value) || 0;
                if (index < usdDenominations.length) {
                    const el = document.getElementById(`usd-${usdDenominations[index]}`);
                    if (el) el.value = count || '';
                }
            });

            // Sync RIEL values from table to form
            const rielDenominations = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];
            const rielRows = document.querySelectorAll('#riel-table tr.denom-row');
            rielRows.forEach((row, index) => {
                const count = parseFloat(row.querySelector('.count-input').value) || 0;
                if (index < rielDenominations.length) {
                    const el = document.getElementById(`riel-${rielDenominations[index]}`);
                    if (el) el.value = count || '';
                }
            });

            // Update form totals
            updateCashCount();
        }

        function applyFilter() {
            const filterDate = document.getElementById('filter_date').value;
            if (!filterDate) {
                alert('សូមជ្រើសរើសថ្ងៃ');
                return;
            }

            // Show loading state on the date input
            const dateInput = document.getElementById('filter_date');
            const originalPlaceholder = dateInput.placeholder;
            dateInput.style.opacity = '0.6';
            dateInput.disabled = true;

            // Make AJAX request
            fetch(`?action=shift_close_receipt&filter_date=${filterDate}`)
                .then(response => response.text())
                .then(html => {
                    // Parse the HTML and update specific sections
                    const parser = new DOMParser();
                    const newDoc = parser.parseFromString(html, 'text/html');

                    // Update the sales breakdown table
                    const newSalesTable = newDoc.querySelector('.receipt-container table:nth-of-type(2)');
                    const currentSalesTable = document.querySelector('.receipt-container table:nth-of-type(2)');
                    if (newSalesTable && currentSalesTable) {
                        currentSalesTable.innerHTML = newSalesTable.innerHTML;
                    }

                    // Update cash reconciliation table
                    const newCashTable = newDoc.querySelector('.receipt-container table:nth-of-type(3)');
                    const currentCashTable = document.querySelector('.receipt-container table:nth-of-type(3)');
                    if (newCashTable && currentCashTable) {
                        currentCashTable.innerHTML = newCashTable.innerHTML;
                    }

                    // Update header info
                    const newHeader = newDoc.querySelector('.header');
                    const currentHeader = document.querySelector('.header');
                    if (newHeader && currentHeader) {
                        currentHeader.innerHTML = newHeader.innerHTML;
                    }

                    // Update current filter date display
                    document.getElementById('current-filter-date').textContent = new Date(filterDate).toLocaleDateString('en-GB');

                    // Re-initialize calculations
                    calculateCash();
                    // Sync form values with table values
                    syncFormWithTable();
                    calculateCompare();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('មានបញ្ហាក្នុងការច្រោះទិន្នន័យ');
                })
                .finally(() => {
                    // Reset date input state
                    dateInput.style.opacity = '1';
                    dateInput.disabled = false;
                });
        }

        function printAndNotify() {
            // Helper to get text from ID or fallback
            const getVal = (id, fallback = '0.00') => {
                const el = document.getElementById(id);
                return el ? el.textContent.replace(/[៛$]/g, '').trim() : fallback;
            };

            // Helper to get value from input by ID or fallback
            const getInp = (id, fallback = '0.00') => {
                const el = document.getElementById(id);
                return el ? el.value.replace(/[៛$]/g, '').trim() : fallback;
            };

            // Gather data for Telegram from current DOM state
            const data = {
                date: document.getElementById('current-filter-date').textContent.trim(),
                pos_sales: getVal('display-pos-sales'),
                table_sales: getVal('display-table-sales'),
                grand_total: getVal('display-grand-total'),
                cash_count: getInp('cash-count-total-final'),
                short_over: getInp('short-over'),
                cashier: "<?php echo addslashes($shift['cashier_name'] ?? $_SESSION['user']['username'] ?? 'Unknown'); ?>"
            };

            // Send to Telegram backend
            fetch('?action=send_shift_receipt_telegram', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                console.log('Telegram notification sent:', res);
                window.print();
            })
            .catch(err => {
                console.error('Failed to send Telegram notification:', err);
                window.print(); // Still print even if Telegram fails
            });
        }
    </script>
</head>
<body onload="calculateCash();">

    <!-- Left Panel: Cash Count Entry -->
    <div class="side-panel">
        <div class="modern-card">
            <div class="card-title">
                <i class="fas fa-wallet" style="color: #3b82f6;"></i>
                Cash Count Entry
            </div>

            <div class="denom-group">
                <div style="font-size: 11px; font-weight: 700; color: #3b82f6; margin-bottom: 10px; text-transform: uppercase;">USD CASH</div>
                <div class="denom-item"><span class="denom-label">មួយរយ ($100)</span><input type="number" id="usd-100" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ហាសិប ($50)</span><input type="number" id="usd-50" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ម្ភៃប្រាំ ($25)</span><input type="number" id="usd-25" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ម្ភៃ ($20)</span><input type="number" id="usd-20" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ដប់ ($10)</span><input type="number" id="usd-10" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ប្រាំ ($5)</span><input type="number" id="usd-5" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">មួយ ($1)</span><input type="number" id="usd-1" min="0" class="modern-input" oninput="updateCashCount()"></div>
            </div>

            <div class="denom-group">
                <div style="font-size: 11px; font-weight: 700; color: #10b981; margin-bottom: 10px; text-transform: uppercase;">RIEL CASH</div>
                <div class="denom-item"><span class="denom-label">ដប់ម៉ឺន (100k)</span><input type="number" id="riel-100000" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ប្រាំម៉ឺន (50k)</span><input type="number" id="riel-50000" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ពីរម៉ឺន (20k)</span><input type="number" id="riel-20000" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">មួយម៉ឺន (10k)</span><input type="number" id="riel-10000" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ប្រាំពាន់ (5k)</span><input type="number" id="riel-5000" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">ពីរពាន់ (2k)</span><input type="number" id="riel-2000" min="0" class="modern-input" oninput="updateCashCount()"></div>
                <div class="denom-item"><span class="denom-label">មួយពាន់ (1k)</span><input type="number" id="riel-1000" min="0" class="modern-input" oninput="updateCashCount()"></div>
            </div>

            <div class="entry-totals">
                <div class="total-row"><span>Total USD:</span><span id="side-usd-total" style="color: #3b82f6; font-weight: 700;">$0.00</span></div>
                <div class="total-row"><span>Total RIEL:</span><span id="side-riel-total" style="color: #10b981; font-weight: 700;">៛0.00</span></div>
                <div class="total-row grand"><span>Grand Total:</span><span id="side-grand-total">$0.00</span></div>
            </div>

            <button onclick="clearAll()" class="modern-btn btn-danger" style="width: 100%; margin-top: 20px;">
                <i class="fas fa-trash-alt"></i> Clear All
            </button>
        </div>
    </div>

    <!-- Middle Panel: The Receipt -->
    <div class="receipt-container">

        <div class="header">
            <div class="title"><?php echo htmlspecialchars($siteName); ?></div>
            <div class="shop-address"><?php echo htmlspecialchars($shopAddress); ?></div>
            <div class="shop-phone">Tel 081 299 916 | 093 799 916 | 092 799 916</div>
            <div style="margin-top: 2mm; font-size: 12px; border-bottom: 1px dashed #000; padding-bottom: 2mm;" class="khmer-text">
                របាយការណ៍បិទវេន - ថ្ងៃ: <?php echo date('d-m-Y', strtotime($filterDate)); ?>
            </div>
            <div style="margin-top: 1mm; font-size: 11px; color: #666;">
                POS Transactions: <?php echo count($transactions); ?> | Table Sales: <?php echo count($tableSales); ?>
            </div>
        </div>

        <div class="section-title">CASH COUNT</div>
        <table>
            <thead></thead>
                <tr><th>Currency / Denomination</th><th>Count</th><th>Amount</th></tr>
            </thead>
            <tbody id="usd-table">
                <tr class="subheader"><th colspan="3">USD CASH</th></tr>
                <tr class="denom-row"><td>មួយរយដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ហាសិបដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ម្ភៃប្រាំដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ម្ភៃដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ដប់ដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ប្រាំដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>មួយដុល្លារ</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
            </tbody>
            <tbody id="riel-table">
                <tr class="subheader"><th colspan="3">RIEL CASH</th></tr>
                <tr class="denom-row"><td>ដប់ម៉ឹនរៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ប្រាំម៉ឺនរៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ពីរម៉ឺនរៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>មួយម៉ឺនរៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ប្រាំពាន់រៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ពីរពាន់រៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>មួយពាន់រៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
                <tr class="denom-row"><td>ប្រាំរយរៀល</td><td><input class="cash-input count-input" readonly></td><td class="amount"><input class="cash-input amount-input" readonly></td></tr>
            </tbody>
            <tfoot>
                <tr><th>Total USD</th><td></td><td class="amount"><span id="usd-total">$0.00</span></td></tr>
                <tr><th>Total RIEL</th><td></td><td class="amount"><span id="riel-total">៛0.00</span></td></tr>
                <tr><th>Cash Count Total</th><td></td><td class="amount"><input class="cash-input" id="cash-count-total-final" value="$0.00" readonly></td></tr>
            </tfoot>
        </table>

        <div class="section-title">SALES BREAKDOWN</div>
        <table>
            <thead>
                <tr><th>Product / Source</th><th class="amount">Amount</th></tr>
            </thead>
            <tbody>
            <?php if (!empty($salesByProduct)): ?>
                <?php foreach ($salesByProduct as $product => $amount): ?>
                    <tr><td><?php echo htmlspecialchars($product); ?></td><td class="amount">$<?php echo number_format($amount, 2); ?></td></tr>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (!empty($tableSales)): ?>
                <tr><td class="khmer-text">លុយជួលតារាងសរុប</td><td class="amount" id="display-table-sales">$<?php echo number_format($totalTableSales, 2); ?></td></tr>
            <?php endif; ?>
            <?php if (!empty($tableSales)): ?>
                <tr><td class="khmer-text">ម៉ោងលេងសរុប</td><td class="amount"><?php echo number_format($totalHoursPlayed, 2); ?> h</td></tr>
            <?php endif; ?>
            <?php if (empty($salesByProduct) && empty($tableSales)): ?>
                <tr><td colspan="2" style="text-align: center; font-style: italic; color: #666;" class="khmer-text">គ្មានទិន្នន័យ</td></tr>
            <?php endif; ?>
            </tbody>
            <tfoot>
                <tr><th>POS Sales</th><td class="amount" id="display-pos-sales">$<?php echo number_format($posNetSale, 2); ?></td></tr>
                <tr style="border-top: 2px solid #000;"><th>Grand Total</th><td class="amount" id="display-grand-total">$<?php echo number_format($netSale, 2); ?></td></tr>
            </tfoot>
        </table>

        <div class="section-title">CASH RECONCILIATION</div>
        <table>
            <tbody>
                <tr><td>Cash Sale</td><td class="amount"><input class="cash-input" id="cash-sale" value="$<?php echo number_format($netSale, 2); ?>" readonly></td></tr>
                <tr><td>Note (Cash/Bank)</td><td><input class="cash-input" id="cash-note" oninput="calculateCompare()"></td></tr>
                <tr><td>Cash on Hand</td><td class="amount"><input class="cash-input" id="cash-on-hand" oninput="calculateTotalCash()"></td></tr>
                <tr><td>Cash Count (from above)</td><td class="amount"><input class="cash-input" id="cash-count-total-reconcile" readonly></td></tr>
                <tr><td>Cash Draw</td><td class="amount"><input class="cash-input" id="cash-draw" oninput="calculateTotalCash()"></td></tr>
                <tr><th>Total Cash on Hand</th><td class="amount"><input class="cash-input" id="total-cash-hand" readonly></td></tr>
                <tr><th>Short / (Over)</th><td class="amount"><input class="cash-input" id="short-over" readonly></td></tr>
            </tbody>
        </table>

        <div class="signature-section">
            <div class="signature-item">
                <div>Signature 1:</div>
                <div class="signature-line"></div>
                <div>Confirm By: <?php echo htmlspecialchars($shift['cashier_name'] ?? ''); ?></div>
            </div>
            <div class="signature-item">
                <div>Signature 2:</div>
                <div class="signature-line"></div>
            </div>
        </div>

        <div class="notes-space khmer-text">
            កន្លែងសម្រាប់ចំណាំបន្ថែម / Space for Additional Notes
        </div>
    </div>

    <!-- Right Panel: Filters -->
    <div class="side-panel">
        <div class="modern-card">
            <div class="card-title">
                <i class="fas fa-filter" style="color: #3b82f6;"></i>
                ច្រោះតាមថ្ងៃ
            </div>
            
            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="date" id="filter_date" value="<?php echo $filterDate; ?>" class="modern-input">
                <button onclick="applyFilter()" class="modern-btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Filter
                </button>
            </div>

            <div class="badge-info">
                <i class="fas fa-info-circle"></i>
                <span>បង្ហាញទិន្នន័យសម្រាប់ថ្ងៃ៖ <b id="current-filter-date"><?php echo date('d/m/Y', strtotime($filterDate)); ?></b></span>
            </div>
        </div>
    </div>

    <!-- Print Button (fixed at bottom) -->
    <div class="print-button-container">
        <button onclick="printAndNotify()" class="print-button">
            <i class="fas fa-print"></i>
            Print / Telegram Notify
        </button>
    </div>
</body>
</html>