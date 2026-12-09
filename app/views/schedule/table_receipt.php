<?php
function formatHours($hours) {
    $totalMinutes = (int) round($hours * 60);
    $h = intdiv($totalMinutes, 60);
    $m = $totalMinutes % 60;
    if ($m === 0) {
        return $h . 'h';
    }
    // Keep it short: drop the "mn" suffix, show like 2h30
    return $h . 'h' . $m;
}

require_once dirname(dirname(__DIR__)) . '/models/Setting.php';
$setting = new Setting();
$siteName = $setting->getValue('site_name') ?? 'Sport Management';
$shopAddress = $setting->getValue('shop_address') ?? 'ក្លឹបកីឡាសប្បាយចិត្ត(Happy sport), សង្កាត់ចោមចៅ,ភ្នំពេញ';
$shopPhone = '081 299 916 | 093 799 916 | 092 799 916'; // Hardcoded to match shift_close_receipt.php

$exchangeRate = (float) ($setting->getValue('exchange_rate') ?: 4000);
$bookingInRiel = $setting->getValue('table_booking_currency') === 'riel';
$bookingCurrencySymbol = $bookingInRiel ? '៛' : '$';
$bookingToUsd = $bookingInRiel ? 1 / $exchangeRate : 1;
$tableTimes = [];
$chargeRows = [];
foreach ($sales as $sale) {
    $start = strtotime($sale['start_time']);
    $minutes = (int) $sale['duration_minutes'];
    $end = $start + $minutes * 60;
    $chargeRows[] = [
        'description' => $sale['table_name'] . ' - ' . ucfirst($sale['day_type']) . ' ' . date('g:i A', $start) . ' - ' . date('g:i A', $end),
        'hours' => formatHours($minutes / 60),
        'amount' => (float) $sale['total_price'],
    ];
}
if ($includeCurrentBooking) {
    $tableTimes = $tableModel->getTableTimes($table['id']);
    $price = (new TableBookingPricing($setting))->calculate($table, $tableTimes);
    $start = strtotime($table['start_time'] ?? '');
    $end = $start + $price['originalMinutes'] * 60;
    $description = $table['name'] . ' - ' . ucfirst($table['day_type']);
    $chargeRows[] = [
        'description' => $description . ' ' . date('g:i A', $start) . ' - ' . date('g:i A', $end),
        'hours' => formatHours($price['originalMinutes'] / 60),
        'amount' => $price['originalPrice'],
    ];
    foreach ($price['addedTimes'] as $time) {
        $timeRange = date('g:i A', strtotime($time['start_time'])) . ' - ' . date('g:i A', strtotime($time['end_time']));
        $shift = empty($time['shift_name']) ? '' : ' (' . $time['shift_name'] . ')';
        $chargeRows[] = [
            'description' => $description . ' ' . $timeRange . $shift . ' (ម៉ោងបន្ថែម)',
            'hours' => formatHours($time['minutes'] / 60),
            'amount' => $time['price'],
        ];
    }
    if ($price['discount'] > 0) {
        $chargeRows[] = ['description' => 'បញ្ចុះតម្លៃ', 'hours' => '', 'amount' => -$price['discount']];
    }
}
$tablePrice = 0;
foreach ($chargeRows as &$charge) {
    $previousTotal = $tablePrice;
    $tablePrice = round($tablePrice + $charge['amount'], 2);
    $charge['firstHalf'] = round(round($tablePrice / 2, 2) - round($previousTotal / 2, 2), 2);
    $charge['secondHalf'] = round($charge['amount'] - $charge['firstHalf'], 2);
}
unset($charge);
$firstHalf = round($tablePrice / 2, 2);
$secondHalf = $tablePrice - $firstHalf;

function showTableCharges(array $charges, $currencySymbol, $amountColumn) {
    foreach ($charges as $charge) {
        $amount = $charge[$amountColumn];
        $formatted = ($amount < 0 ? '-' : '') . $currencySymbol . number_format(abs($amount), 2);
        ?>
        <tr>
            <td><?= htmlspecialchars($charge['description']) ?></td>
            <td><?= $charge['hours'] ?></td>
            <td><?= $charge['hours'] === '' ? '' : $formatted ?></td>
            <td><?= $formatted ?></td>
        </tr>
        <?php
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Receipt - <?php echo htmlspecialchars($table['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@100..700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Kantumruy Pro', sans-serif;
        }
        @media print {
            @page {
                margin: 0;
            }
            .no-print {
                display: none;
            }
            body {
                print-color-adjust: exact;
                margin: 0;
                padding: 0;
                width: 72.1mm;
                height: 210mm;
                font-size: 18px;
                box-sizing: border-box;
            }
            .receipt-container {
                box-shadow: none;
                border: none;
                width: 72.1mm;
                height: auto;
                max-height: 210mm;
                margin: 0;
                margin-top: 0 !important;
                padding: 2mm;
                font-size: 18px;
                color: black;
            }
            .header-section {
                background: white !important;
                color: black !important;
                border-bottom: 2px solid #000;
            }
            .header-section h1 {
                text-shadow: none;
            }
            .total-section {
                background: white !important;
            }
        }
        .receipt-container {
            width: 80mm;
            margin: 0 auto;
            position: relative;
            top: -1rem;
            background: white;
            border: 1px solid black;
            min-height: 60vh;
            padding: 2mm;
            font-size: 13px;
            font-weight: bold;
        }
        .header-section {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 5px;
        }
        .header-section h1 {
            font-size: 16px;
            font-weight: bold;
            margin: 5px 0;
          
        }
        .header-section p {
            margin: 2px 0;
            font-size: 12px;
            color: black;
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
        .info-section {
            margin-bottom: 5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 13px;
        }
        .table-section {
            margin-bottom: 5px;
        }
        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin: 10px 0;
        }
        .receipt-table th, .receipt-table td {
            border: 1px solid #000;
            padding: 8px 6px;
            text-align: left;
            vertical-align: top;
        }
        .receipt-table th {
            background: none;
            font-weight: bold;
            color: black;
            text-transform: uppercase;
            font-size: 12px;
        }
        .receipt-table tbody tr:nth-child(even) {
            background: none;
        }
        .receipt-table tbody tr.receipt-header {
            background: none !important;
            color: black;
            font-weight: bold;
            text-align: center;
        }
        .receipt-table tbody tr.receipt-header td {
            border: 1px solid black;
            text-align: center;
        }
        .receipt-table td {
            color: black;
        }
        .receipt-table td:last-child {
            text-align: right;
            font-weight: bold;
        }
        .total-section {
            border-top: 2px solid #000;
            padding-top: 12px;
            text-align: right;
            font-weight: bold;
            padding: 12px;
            border-radius: 0 0 5px 5px;
            font-size: 12px;
        }
        .qr-box {
            display: block;
            margin: 6px;
            
        }
        .qr-img {
            width: 120px;
            height: 120px;
            border: none;
            padding: 0;
            background: transparent;
        }
        @media (max-width: 480px) {
            .qr-img {
                width: 80px;
                height: 80px;
            }
        }
        .name-qr{
            text-align: left;
            font-size: 10px;
            margin-left: 2.6rem;
            margin-top: 4px;
        }
    </style>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-7xl mx-auto flex">
        <div class="w-1/4 pr-4 no-print sticky top-0 h-screen">
            <div class="flex flex-col items-start space-y-2">
                <button onclick="printAll()" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600 w-full text-left">
                    <i class="fas fa-print mr-2"></i>Print All Receipts
                </button>
                <button onclick="printReceipt('receipt-1')" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 w-full text-left">
                    <i class="fas fa-print mr-2"></i>Print Receipt 1
                </button>
                <button onclick="printReceipt('receipt-2')" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 w-full text-left">
                    <i class="fas fa-print mr-2"></i>Print Receipt 2
                </button>
                <button onclick="printReceipt('receipt-3')" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 w-full text-left">
                    <i class="fas fa-print mr-2"></i>Print Receipt 3
                </button>
                <button onclick="window.close()" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 w-full text-left">
                    <i class="fas fa-times mr-2"></i>Close
                </button>
            </div>
        </div>
        <div class="w-3/4 flex flex-col items-center space-y-8">
    <div class="receipt-container no-print" id="receipt-1">
        <!-- Header Section -->
        <div class="header-section">
            <div style="font-size: 10px; text-align: right;"><?php echo date('g:i A', time()); ?></div>
            <h1><?php echo htmlspecialchars($siteName); ?></h1>
            <div class="shop-address"><?php echo htmlspecialchars($shopAddress); ?></div>
            <div class="shop-phone">Tel <?php echo htmlspecialchars($shopPhone); ?></div>
            <p>វគ្គយបត្រ</p>
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-row">
                <span>លេខតារាង:</span>
                <span><?php echo htmlspecialchars($table['table_number'] ?? $table['id']); ?></span>
            </div>
            <div class="info-row">
                <span>ឈ្មោះអ្នកបើកវគ្គ:</span>
                <span><?php echo htmlspecialchars($_SESSION['user']['username'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-row">
                <span>ម៉ោងលេង:</span>
                <span><?php 
                    // Prefer sale's actual stop_time when available
                    $start = null; $end = null;
                    if (!empty($sales) && isset($sales[0]['start_time'])) {
                        $start = strtotime($sales[0]['start_time']);
                        $durMin = intval($sales[0]['duration_minutes'] ?? 0);
                        if ($durMin > 0) {
                            $end = $start + ($durMin * 60);
                        } elseif (!empty($sales[0]['stop_time'])) {
                            $end = strtotime($sales[0]['stop_time']);
                        } else {
                            $end = $start;
                        }
                    } else {
                        // Fallback for inactive tables without sales: include added times
                        $start = strtotime($table['start_time'] ?? '');
                        if (empty($start) || $start <= 0) {
                            // Try earliest added time if available
                            if (!empty($tableTimes)) {
                                $start = strtotime($tableTimes[0]['start_time']);
                            } else {
                                $start = strtotime('12:00:00');
                            }
                        }
                        $baseMinutes = 0;
                        if (!empty($table['duration_hours'])) {
                            $baseMinutes = intval(round($table['duration_hours'] * 60));
                        } else {
                            $baseMinutes = intval($table['minutes'] ?? 0);
                        }
                        $addedMinutes = 0;
                        if (!empty($tableTimes)) {
                            foreach ($tableTimes as $tt) {
                                $ts = strtotime($tt['start_time']);
                                $te = strtotime($tt['end_time']);
                                if ($te > $ts) { $addedMinutes += round(($te - $ts) / 60); }
                            }
                        }
                        $end = $start + (($baseMinutes + $addedMinutes) * 60);
                    }
                    echo date('g:i A', $start) . ' - ' . date('g:i A', $end);
                ?></span>
            </div>
            <div class="info-row">
                <span>កាលបរិច្ឆេទ:</span>
                <span><?php 
                    $dateRef = strtotime($table['created_at'] ?? '');
                    if (!$dateRef || $dateRef <= 0) {
                        if (!empty($sales) && isset($sales[0]['start_time'])) {
                            $dateRef = strtotime($sales[0]['start_time']);
                            if ($dateRef && date('Y', $dateRef) === '2000') {
                                $stopTs = !empty($sales[0]['stop_time']) ? strtotime($sales[0]['stop_time']) : null;
                                $dateRef = $stopTs ?: time();
                            }
                        } else {
                            $st = strtotime($table['start_time'] ?? '');
                            if ($st && date('Y', $st) !== '2000') {
                                $dateRef = $st;
                            } else {
                                $bd = !empty($table['booking_date']) ? strtotime($table['booking_date']) : null;
                                $dateRef = $bd ?: time();
                            }
                        }
                    }
                    echo date('d/m/Y g:i A', $dateRef ?: time()) . ' (បង្កើត)';
                ?></span>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-section">
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>បរិយាយ</th>
                        <th>ចំនួន</th>
                        <th>តម្លៃ</th>
                        <th>សរុប</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $posTotal = 0;
                    showTableCharges($chargeRows, $bookingCurrencySymbol, 'amount');
                    ?>

                    <?php if (!empty($posTransactions)): ?>
                        <?php
                        $groupedPos = [];
                        foreach ($posTransactions as $pos) {
                            $receipt = $pos['receipt_number'];
                            if (!isset($groupedPos[$receipt])) $groupedPos[$receipt] = [];
                            $groupedPos[$receipt][] = $pos;
                        }
                        foreach ($groupedPos as $receiptNum => $transactions): ?>
                        <tr class="receipt-header"><td colspan="4">Receipt <?php echo $receiptNum; ?> - បង្កាន់ដៃលេខ <?php echo $receiptNum; ?></td></tr>
                        <?php foreach ($transactions as $pos): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($pos['product_name']); ?></td>
                            <td><?php echo $pos['quantity']; ?></td>
                            <td><?php echo '$' . number_format($pos['price'], 2); ?></td>
                            <td><?php echo '$' . number_format($pos['price'] * $pos['quantity'], 2); ?></td>
                        </tr>
                        <?php $posTotal += $pos['price'] * $pos['quantity']; ?>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $combinedTotal = $tablePrice * $bookingToUsd + $posTotal; ?>

        <!-- Total Section -->
        <div class="total-section">
            <div>សរុប: $<?php echo number_format($combinedTotal, 2); ?></div>
            <div>សរុប: ៛<?php echo number_format($combinedTotal * $exchangeRate, 0); ?></div>
        </div>

        <!-- Payment QR(s) -->
        <?php
        // Render uploaded QR codes from settings (if any)
        $qrs = $setting->getQRs();
        if (!empty($qrs)):
        ?>
        <div class="text-center mt-2" style="margin-top:8px;">
            <?php foreach ($qrs as $qr):
                $qrSrc = 'data:' . ($qr['mime'] ?? 'image/png') . ';base64,' . base64_encode($qr['data']);
            ?>
                <div class="qr-box">
                    <img src="<?php echo htmlspecialchars($qrSrc); ?>" alt="<?php echo htmlspecialchars($qr['name'] ?? 'QR'); ?>" class="qr-img">
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>

    <!-- Split Receipt -->
    <div class="receipt-container mt-8" id="receipt-2">
        <!-- Header Section -->
        <div class="header-section">
            <div style="font-size: 10px; text-align: right;"><?php echo date('g:i A', time()); ?></div>
            <h1><?php echo htmlspecialchars($siteName); ?></h1>
            <div class="shop-address"><?php echo htmlspecialchars($shopAddress); ?></div>
            <div class="shop-phone">Tel <?php echo htmlspecialchars($shopPhone); ?></div>
            <p>វគ្គយបត្រ</p>
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-row">
                <span>លេខតារាង:</span>
                <span><?php echo htmlspecialchars($table['table_number'] ?? $table['id']); ?></span>
            </div>
            <div class="info-row">
                <span>ឈ្មោះអ្នកបើកវគ្គ:</span>
                <span><?php echo htmlspecialchars($_SESSION['user']['username'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-row">
                <span>ម៉ោងលេង:</span>
                <span><?php 
                    // Prefer sale timing when available
                    $start = null; $end = null;
                    if (!empty($sales) && isset($sales[0]['start_time'])) {
                        $start = strtotime($sales[0]['start_time']);
                        $durMin = intval($sales[0]['duration_minutes'] ?? 0);
                        if ($durMin > 0) {
                            $end = $start + ($durMin * 60);
                        } elseif (!empty($sales[0]['stop_time'])) {
                            $end = strtotime($sales[0]['stop_time']);
                        } else {
                            $end = $start;
                        }
                    } else {
                        // Fallback for inactive tables without sales: include added times
                        $start = strtotime($table['start_time'] ?? '');
                        if (empty($start) || $start <= 0) {
                            // Try earliest added time if available
                            if (!empty($tableTimes)) {
                                $start = strtotime($tableTimes[0]['start_time']);
                            } else {
                                $start = strtotime('12:00:00');
                            }
                        }
                        $baseMinutes = 0;
                        if (!empty($table['duration_hours'])) {
                            $baseMinutes = intval(round($table['duration_hours'] * 60));
                        } else {
                            $baseMinutes = intval($table['minutes'] ?? 0);
                        }
                        $addedMinutes = 0;
                        if (!empty($tableTimes)) {
                            foreach ($tableTimes as $tt) {
                                $ts = strtotime($tt['start_time']);
                                $te = strtotime($tt['end_time']);
                                if ($te > $ts) { $addedMinutes += round(($te - $ts) / 60); }
                            }
                        }
                        $end = $start + (($baseMinutes + $addedMinutes) * 60);
                    }
                    echo date('g:i A', $start) . ' - ' . date('g:i A', $end);
                ?></span>
            </div>
            <div class="info-row">
                <span>កាលបរិច្ឆេទ:</span>
                <span><?php 
                    $dateRef = strtotime($table['created_at'] ?? '');
                    if (!$dateRef || $dateRef <= 0) {
                        if (!empty($sales) && isset($sales[0]['start_time'])) {
                            $dateRef = strtotime($sales[0]['start_time']);
                            if ($dateRef && date('Y', $dateRef) === '2000') {
                                $stopTs = !empty($sales[0]['stop_time']) ? strtotime($sales[0]['stop_time']) : null;
                                $dateRef = $stopTs ?: time();
                            }
                        } else {
                            $st = strtotime($table['start_time'] ?? '');
                            if ($st && date('Y', $st) !== '2000') {
                                $dateRef = $st;
                            } else {
                                $bd = !empty($table['booking_date']) ? strtotime($table['booking_date']) : null;
                                $dateRef = $bd ?: time();
                            }
                        }
                    }
                    echo date('d/m/Y g:i A', $dateRef ?: time()) . ' (បង្កើត)';
                ?></span>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-section">
            <?php
            $pos2Filtered = [];
            $pos2Total = 0;
            // Filter POS transactions for receipt 2
            if (!empty($posTransactions)) {
                foreach ($posTransactions as $p) {
                    if (intval($p['receipt_number']) === 2) {
                        $pos2Filtered[] = $p;
                    }
                }
            }
            ?>
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>បរិយាយ</th>
                        <th>ចំនួន</th>
                        <th>តម្លៃ</th>
                        <th>សរុប</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    showTableCharges($chargeRows, $bookingCurrencySymbol, 'firstHalf');
                    ?>
                    <?php if (!empty($pos2Filtered)): ?>
                        <?php foreach ($pos2Filtered as $pos): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pos['product_name']); ?></td>
                                <td><?php echo $pos['quantity']; ?></td>
                                <td><?php echo '$' . number_format($pos['price'], 2); ?></td>
                                <td><?php echo '$' . number_format($pos['price'] * $pos['quantity'], 2); ?></td>
                            </tr>
                            <?php $pos2Total += $pos['price'] * $pos['quantity']; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Total Section -->
        <div class="total-section">
            <?php 
            $splitTotalAmount = $firstHalf * $bookingToUsd + $pos2Total;
            ?>
            <div>សរុប: $<?php echo number_format($splitTotalAmount, 2); ?></div>
            <div>សរុប: ៛<?php echo number_format($splitTotalAmount * $exchangeRate, 0); ?></div>
        </div>

        <!-- Payment QR(s) -->
        <?php
        if (empty($qrs)) {
            $qrs = $setting->getQRs();
        }
        if (!empty($qrs)):
        ?>
        <div class="text-center mt-2" style="margin-top:8px;">
            <?php foreach ($qrs as $qr):
                $qrSrc = 'data:' . ($qr['mime'] ?? 'image/png') . ';base64,' . base64_encode($qr['data']);
            ?>
                <div class="qr-box">
                    <img src="<?php echo htmlspecialchars($qrSrc); ?>" alt="<?php echo htmlspecialchars($qr['name'] ?? 'QR'); ?>" class="qr-img">
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>

    <!-- Third Receipt -->
    <div class="receipt-container mt-8" id="receipt-3">
        <!-- Header Section -->
        <div class="header-section">
            <div style="font-size: 10px; text-align: right;"><?php echo date('g:i A', time()); ?></div>
            <h1><?php echo htmlspecialchars($siteName); ?></h1>
            <div class="shop-address"><?php echo htmlspecialchars($shopAddress); ?></div>
            <div class="shop-phone">Tel <?php echo htmlspecialchars($shopPhone); ?></div>
            <p>វគ្គយបត្រ</p>
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-row">
                <span>លេខតារាង:</span>
                <span><?php echo htmlspecialchars($table['table_number'] ?? $table['id']); ?></span>
            </div>
            <div class="info-row">
                <span>ឈ្មោះអ្នកបើកវគ្គ:</span>
                <span><?php echo htmlspecialchars($_SESSION['user']['username'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-row">
                <span>ម៉ោងលេង:</span>
                <span><?php 
                    $start = null; $end = null;
                    if (!empty($sales) && isset($sales[0]['start_time'])) {
                        $start = strtotime($sales[0]['start_time']);
                        $durMin = intval($sales[0]['duration_minutes'] ?? 0);
                        if ($durMin > 0) {
                            $end = $start + ($durMin * 60);
                        } elseif (!empty($sales[0]['stop_time'])) {
                            $end = strtotime($sales[0]['stop_time']);
                        } else {
                            $end = $start;
                        }
                    } else {
                        // Fallback for inactive tables without sales: include added times
                        $start = strtotime($table['start_time'] ?? '');
                        if (empty($start) || $start <= 0) {
                            // Try earliest added time if available
                            if (!empty($tableTimes)) {
                                $start = strtotime($tableTimes[0]['start_time']);
                            } else {
                                $start = strtotime('12:00:00');
                            }
                        }
                        $baseMinutes = 0;
                        if (!empty($table['duration_hours'])) {
                            $baseMinutes = intval(round($table['duration_hours'] * 60));
                        } else {
                            $baseMinutes = intval($table['minutes'] ?? 0);
                        }
                        $addedMinutes = 0;
                        if (!empty($tableTimes)) {
                            foreach ($tableTimes as $tt) {
                                $ts = strtotime($tt['start_time']);
                                $te = strtotime($tt['end_time']);
                                if ($te > $ts) { $addedMinutes += round(($te - $ts) / 60); }
                            }
                        }
                        $end = $start + (($baseMinutes + $addedMinutes) * 60);
                    }
                    echo date('g:i A', $start) . ' - ' . date('g:i A', $end);
                ?></span>
            </div>
            <div class="info-row">
                <span>កាលបរិច្ឆេទ:</span>
                <span><?php 
                    $dateRef = strtotime($table['created_at'] ?? '');
                    if (!$dateRef || $dateRef <= 0) {
                        if (!empty($sales) && isset($sales[0]['start_time'])) {
                            $dateRef = strtotime($sales[0]['start_time']);
                            if ($dateRef && date('Y', $dateRef) === '2000') {
                                $stopTs = !empty($sales[0]['stop_time']) ? strtotime($sales[0]['stop_time']) : null;
                                $dateRef = $stopTs ?: time();
                            }
                        } else {
                            $st = strtotime($table['start_time'] ?? '');
                            if ($st && date('Y', $st) !== '2000') {
                                $dateRef = $st;
                            } else {
                                $bd = !empty($table['booking_date']) ? strtotime($table['booking_date']) : null;
                                $dateRef = $bd ?: time();
                            }
                        }
                    }
                    echo date('d/m/Y g:i A', $dateRef ?: time()) . ' (បង្កើត)';
                ?></span>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-section">
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>បរិយាយ</th>
                        <th>ចំនួន</th>
                        <th>តម្លៃ</th>
                        <th>សរុប</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $pos3Filtered = [];
                    $pos3Total = 0;
                    // Filter POS transactions for receipt 3
                    if (!empty($posTransactions)) {
                        foreach ($posTransactions as $p) {
                            if (intval($p['receipt_number']) === 3) {
                                $pos3Filtered[] = $p;
                            }
                        }
                    }
                    showTableCharges($chargeRows, $bookingCurrencySymbol, 'secondHalf');
                    ?>
                    <?php if (!empty($pos3Filtered)): ?>
                        <?php foreach ($pos3Filtered as $pos): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pos['product_name']); ?></td>
                                <td><?php echo $pos['quantity']; ?></td>
                                <td><?php echo '$' . number_format($pos['price'], 2); ?></td>
                                <td><?php echo '$' . number_format($pos['price'] * $pos['quantity'], 2); ?></td>
                            </tr>
                            <?php $pos3Total += $pos['price'] * $pos['quantity']; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Total Section -->
        <div class="total-section">
            <?php 
            $thirdTotalAmount = $secondHalf * $bookingToUsd + $pos3Total;
            ?>
            <div>សរុប: $<?php echo number_format($thirdTotalAmount, 2); ?></div>
            <div>សរុប: ៛<?php echo number_format($thirdTotalAmount * $exchangeRate, 0); ?></div>
        </div>

        <!-- Payment QR(s) -->
        <?php
        if (empty($qrs)) {
            $qrs = $setting->getQRs();
        }
        if (!empty($qrs)):
        ?>
        <div class="text-center mt-2" style="margin-top:8px;">
            <?php foreach ($qrs as $qr):
                $qrSrc = 'data:' . ($qr['mime'] ?? 'image/png') . ';base64,' . base64_encode($qr['data']);
            ?>
                <div class="qr-box">
                    <img src="<?php echo htmlspecialchars($qrSrc); ?>" alt="<?php echo htmlspecialchars($qr['name'] ?? 'QR'); ?>" class="qr-img">
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
    </div>
</body>
<script>
function printAll() {
    var style = document.createElement('style');
    style.innerHTML = '@media print { body { width: auto !important; height: auto !important; } .receipt-container { width: 80mm; margin: 0 auto 20px; } }';
    document.head.appendChild(style);
    window.print();
    document.head.removeChild(style);
}
function printReceipt(receiptId) {
    // Hide all receipts
    document.getElementById('receipt-1').style.display = 'none';
    document.getElementById('receipt-2').style.display = 'none';
    document.getElementById('receipt-3').style.display = 'none';
    // Show only the selected receipt
    document.getElementById(receiptId).style.display = 'block';
    // Print
    window.print();
    // Show all receipts again
    document.getElementById('receipt-1').style.display = 'block';
    document.getElementById('receipt-2').style.display = 'block';
    document.getElementById('receipt-3').style.display = 'block';
}
</script>
</html>