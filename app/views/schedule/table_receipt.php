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

        <?php
        // Get table name (prefer actual table/sale name, then settings fallback)
        require_once dirname(dirname(__DIR__)) . '/models/Setting.php';
        $setting = new Setting();
        $tableNumber = $table['table_number'] ?? $table['id'];
        $tableName = !empty($table['name']) ? $table['name'] : ($setting->getValue('table_name_' . $tableNumber) ?: ('Table ' . $tableNumber));

        // Get table times
        require_once dirname(dirname(__DIR__)) . '/models/GameTable.php';
        $tableModel = new GameTable();
        $tableTimes = $tableModel->getTableTimes($table['id']);
        $timeStr = '';
        if (!empty($tableTimes)) {
            $timeStr = implode(', ', array_map(function($t) { 
                $time = date('g:i A', strtotime($t['start_time'])) . ' - ' . date('g:i A', strtotime($t['end_time']));
                if (!empty($t['shift_name'])) {
                    $time .= ' (' . $t['shift_name'] . ')';
                }
                return $time;
            }, $tableTimes)) . ' ';
        }

        // Determine table price based on discount
        // $tablePrice = (floatval($table['discount'] ?? 0) > 0) ? floatval($table['total_price'] ?? 0) : (floatval($table['original_price'] ?? 0) + floatval($table['added_price'] ?? 0));
        // Removed: will compute accurately below
        $tablePrice = 0; // Placeholder
        ?>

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
                    // Separate table booking charges from POS (product) totals to avoid double counting
                    $tableCharges = 0;
                    $posTotal = 0;
                    if (!empty($sales)):
                        foreach ($sales as $sale):
                            // Compute accurate price minute by minute
                            $startTs = strtotime($sale['start_time']);
                            $durMin = intval($sale['duration_minutes'] ?? 0);
                            $endTs = $startTs + ($durMin * 60);
                            
                            // Determine table type
                            $tableNumber = $sale['table_number'] ?? 1;
                            $tableType = 'small';
                            $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                            $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                            $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                            $smallList = array_map('intval', explode(',', $smallNumbers));
                            $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                            $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                            if (in_array($tableNumber, $bigBackList)) $tableType = 'big_back';
                            else if (in_array($tableNumber, $bigFrontList)) $tableType = 'big_front';
                            
                            $dayType = $sale['day_type'] ?? 'normal';
                            $dayTypeStr = ($dayType === 'holiday') ? 'weekend' : $dayType;
                            $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                            $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
                            
                            $computedPrice = 0;
                            $curTime = $startTs;
                            while ($curTime < $endTs) {
                                $hour = intval(date('H', $curTime));
                                $currentShiftType = 'morning';
                                if ($hour >= 6 && $hour < 16) {
                                    $currentShiftType = 'morning';
                                } else if ($hour >= 16 && $hour < 18) {
                                    $currentShiftType = 'afternoon';
                                } else {
                                    $currentShiftType = 'night';
                                }
                                $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $currentShiftType;
                                $pricePerHour = $setting->getValue($priceKey);
                                if (empty($pricePerHour)) {
                                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                    $basePrice = $setting->getValue($basePriceKey);
                                    if (empty($basePrice)) {
                                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                        $basePrice = ($dayType === 'weekend') ? $weekendPrice : (($dayType === 'holiday') ? $holidayPrice : $normalPrice);
                                    }
                                    $shiftMultiplier = ($currentShiftType === 'afternoon') ? 1.5 : (($currentShiftType === 'night') ? 2.0 : 1.0);
                                    $pricePerHour = $basePrice * $shiftMultiplier;
                                }
                                if ($bookingCurrency === 'riel') {
                                    $pricePerHour *= $exchangeRate;
                                }
                                $computedPrice += $pricePerHour / 60;
                                $curTime += 60;
                            }
                            $computedPrice = max(0, $computedPrice - floatval($sale['discount'] ?? 0));
                            
                            // Build description with time range from sale
                            $timeRange = date('g:i A', $startTs) . ' - ' . date('g:i A', $endTs);
                            $description = htmlspecialchars($sale['table_name']) . ' - ' . ucfirst(htmlspecialchars($sale['day_type'])) . ' ' . $timeRange;
                            $quantity = formatHours($durMin / 60);
                            $price = '$' . number_format($computedPrice, 2);
                            $subtotal = '$' . number_format($computedPrice, 2);
                            $tableCharges += $computedPrice;
                    ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $price; ?></td>
                            <td><?php echo $subtotal; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <?php
                        // Calculate for the table and added times
                        $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                        $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
                        
                        // Determine table type dynamically
                        $tableType = 'small';
                        $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                        $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                        $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                        
                        $smallList = array_map('intval', explode(',', $smallNumbers));
                        $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                        $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                        
                        $tableNumber = $table['table_number'] ?? 0;
                        $tableName = $table['name'] ?? '';
                        
                        // Extract number from name if not set
                        if ($tableNumber == 0) {
                            if (preg_match('/Table\s+(\d+)/i', $tableName, $matches)) {
                                $tableNumber = intval($matches[1]);
                            }
                        }
                        
                        if (in_array($tableNumber, $smallList)) {
                            $tableType = 'small';
                        } elseif (in_array($tableNumber, $bigBackList)) {
                            $tableType = 'big_back';
                        } elseif (in_array($tableNumber, $bigFrontList)) {
                            $tableType = 'big_front';
                        }
                        
                        // Name-based override
                        if (strpos($tableName, 'ធំ') !== false) {
                            if (strpos($tableName, 'ក្រោយ') !== false) {
                                $tableType = 'big_back';
                            } elseif (strpos($tableName, 'មុខ') !== false) {
                                $tableType = 'big_front';
                            } else {
                                $tableType = 'big_back';
                            }
                        }

                        // Determine shift type (use stored if available, else detect from time)
                        $shiftType = $table['shift_type'] ?? '';
                        if (empty($shiftType)) {
                            $startHour = date('H', strtotime($table['start_time']));
                            if ($startHour >= 6 && $startHour < 16) {
                                $shiftType = 'morning';
                            } elseif ($startHour >= 16 && $startHour < 18) {
                                $shiftType = 'afternoon';
                            } else {
                                $shiftType = 'night';
                            }
                        }

                        // Get price per hour based on table type, day type, shift
                        $dayTypeStr = ($table['day_type'] === 'holiday') ? 'weekend' : $table['day_type'];
                        $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $shiftType;
                        $pricePerHour = $setting->getValue($priceKey);
                        if (empty($pricePerHour)) {
                            // Fallback
                            $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                            $basePrice = $setting->getValue($basePriceKey);
                            if (empty($basePrice)) {
                                $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                $basePrice = ($table['day_type'] === 'weekend') ? $weekendPrice : (($table['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                            }
                            
                            $shiftMultiplier = 1.0;
                            if ($shiftType === 'afternoon') {
                                $shiftMultiplier = 1.5;
                            } elseif ($shiftType === 'night') {
                                $shiftMultiplier = 2.0;
                            }
                            $pricePerHour = $basePrice * $shiftMultiplier;
                        }
                        
                        // Apply currency conversion
                        if ($bookingCurrency === 'riel') {
                            $pricePerHour *= $exchangeRate;
                        }

                        // Original table time - compute minute-by-minute to respect shift boundaries
                        $originalStart = strtotime($table['start_time']);
                        $originalEnd = $originalStart + ($table['minutes'] * 60);
                        $originalPrice = 0;
                        $cur = $originalStart;
                        while ($cur < $originalEnd) {
                            $hr = intval(date('H', $cur));
                            $curShiftType = ($hr >= 6 && $hr < 16) ? 'morning' : (($hr >= 16 && $hr < 18) ? 'afternoon' : 'night');
                            $curKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $curShiftType;
                            $curPerHour = $setting->getValue($curKey);
                            if (empty($curPerHour)) {
                                $baseKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                $base = $setting->getValue($baseKey);
                                if (empty($base)) {
                                    $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                    $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                    $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                    $base = ($table['day_type'] === 'weekend') ? $weekendPrice : (($table['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                                }
                                $mult = ($curShiftType === 'afternoon') ? 1.5 : (($curShiftType === 'night') ? 2.0 : 1.0);
                                $curPerHour = $base * $mult;
                            }
                            if ($bookingCurrency === 'riel') { $curPerHour *= $exchangeRate; }
                            $originalPrice += $curPerHour / 60;
                            $cur += 60;
                        }
                        $originalPrice = max(0, $originalPrice - floatval($table['discount'] ?? 0));
                        $description = htmlspecialchars($tableName) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . date('g:i A', $originalStart) . ' - ' . date('g:i A', $originalEnd);
                        $quantity = formatHours(($table['minutes'] ?? 0) / 60);
                        $priceStr = '$' . number_format($originalPrice, 2); // show multiplied amount
                        $subtotal = '$' . number_format($originalPrice, 2);
                        $tableCharges += $originalPrice;
                        ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $priceStr; ?></td>
                            <td><?php echo $subtotal; ?></td>
                        </tr>
                        <?php if (floatval($table['discount'] ?? 0) > 0): ?>
                        <tr>
                            <td class="khmer-text">បញ្ចុះតម្លៃ</td>
                            <td></td>
                            <td></td>
                            <td class="amount">-$<?php echo number_format($table['discount'], 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php
                        // Added times - compute minute-by-minute to respect shift boundaries
                        foreach ($tableTimes as $time):
                            $start = strtotime($time['start_time']);
                            $end = strtotime($time['end_time']);
                            $durationMinutes = max(0, round(($end - $start) / 60));
                            $timePrice = 0;
                            $curT = $start;
                            while ($curT < $end) {
                                $h = intval(date('H', $curT));
                                $timeShiftType = ($h >= 6 && $h < 16) ? 'morning' : (($h >= 16 && $h < 18) ? 'afternoon' : 'night');
                                $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                                $timePricePerHour = $setting->getValue($timePriceKey);
                                if (empty($timePricePerHour)) {
                                    $baseKey2 = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                    $base2 = $setting->getValue($baseKey2);
                                    if (empty($base2)) {
                                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                        $base2 = ($table['day_type'] === 'weekend') ? $weekendPrice : (($table['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                                    }
                                    $mult2 = ($timeShiftType === 'afternoon') ? 1.5 : (($timeShiftType === 'night') ? 2.0 : 1.0);
                                    $timePricePerHour = $base2 * $mult2;
                                }
                                if ($bookingCurrency === 'riel') { $timePricePerHour *= $exchangeRate; }
                                $timePrice += $timePricePerHour / 60;
                                $curT += 60;
                            }
                            $timeDesc = htmlspecialchars($tableName) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . date('g:i A', $start) . ' - ' . date('g:i A', $end);
                            if (!empty($time['shift_name'])) {
                                $timeDesc .= ' (' . $time['shift_name'] . ')';
                            }
                            $timeDesc .= ' (ម៉ោងបន្ថែម)';
                            $timeQuantity = formatHours($durationMinutes / 60);
                            $timeSubtotal = '$' . number_format($timePrice, 2);
                            $tableCharges += $timePrice;
                        ?>
                        <tr>
                            <td><?php echo $timeDesc; ?></td>
                            <td><?php echo $timeQuantity; ?></td>
                            <td><?php echo '$' . number_format($timePrice, 2); ?></td>
                            <td><?php echo $timeSubtotal; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php $tableTotal = $tableCharges; ?>
                    <?php $tablePrice = $tableCharges; // Use computed table charges ?>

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

        <?php // $tableTotal already set to table charges above; combined total is table charges + all POS totals
        $combinedTotal = $tablePrice + $posTotal; ?>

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
                    if (!empty($sales)):
                        foreach ($sales as $sale):
                            // Compute accurate price minute by minute (same as receipt-1)
                            $startTs = strtotime($sale['start_time']);
                            $durMin = intval($sale['duration_minutes'] ?? 0);
                            $endTs = $startTs + ($durMin * 60);
                            
                            $tableNumber = $sale['table_number'] ?? 1;
                            $tableType = 'small';
                            $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                            $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                            $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                            $smallList = array_map('intval', explode(',', $smallNumbers));
                            $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                            $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                            if (in_array($tableNumber, $bigBackList)) $tableType = 'big_back';
                            else if (in_array($tableNumber, $bigFrontList)) $tableType = 'big_front';
                            
                            $dayType = $sale['day_type'] ?? 'normal';
                            $dayTypeStr = ($dayType === 'holiday') ? 'weekend' : $dayType;
                            $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                            $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
                            
                            $computedPrice = 0;
                            $curTime = $startTs;
                            while ($curTime < $endTs) {
                                $hour = intval(date('H', $curTime));
                                $currentShiftType = 'morning';
                                if ($hour >= 6 && $hour < 16) {
                                    $currentShiftType = 'morning';
                                } else if ($hour >= 16 && $hour < 18) {
                                    $currentShiftType = 'afternoon';
                                } else {
                                    $currentShiftType = 'night';
                                }
                                $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $currentShiftType;
                                $pricePerHour = $setting->getValue($priceKey);
                                if (empty($pricePerHour)) {
                                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                    $basePrice = $setting->getValue($basePriceKey);
                                    if (empty($basePrice)) {
                                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                        $basePrice = ($dayType === 'weekend') ? $weekendPrice : (($dayType === 'holiday') ? $holidayPrice : $normalPrice);
                                    }
                                    $shiftMultiplier = ($currentShiftType === 'afternoon') ? 1.5 : (($currentShiftType === 'night') ? 2.0 : 1.0);
                                    $pricePerHour = $basePrice * $shiftMultiplier;
                                }
                                if ($bookingCurrency === 'riel') {
                                    $pricePerHour *= $exchangeRate;
                                }
                                $computedPrice += $pricePerHour / 60;
                                $curTime += 60;
                            }
                            $computedPrice = max(0, $computedPrice - floatval($sale['discount'] ?? 0));
                            
                            // Build description with time range from sale
                            $timeRange = date('g:i A', $startTs) . ' - ' . date('g:i A', $endTs);
                            $description = htmlspecialchars($tableName) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . $timeRange;
                            $quantity = formatHours($durMin / 60);
                            $price = '$' . number_format($computedPrice / 2, 2);
                            $subtotal = '$' . number_format($computedPrice / 2, 2);
                    ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $price; ?></td>
                            <td><?php echo $subtotal; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <?php
                        // Original table time
                        $originalPriceSplit = $originalPrice / 2;
                        $priceStrSplit = '$' . number_format($originalPriceSplit, 2);
                        ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $priceStrSplit; ?></td>
                            <td><?php echo '$' . number_format($originalPriceSplit, 2); ?></td>
                        </tr>
                        <?php
                        // Added times - recalculate for each
                        foreach ($tableTimes as $time):
                            $start = strtotime($time['start_time']);
                            $end = strtotime($time['end_time']);
                            $durationMinutes = round(($end - $start) / 60);
                            $durationHours = $durationMinutes / 60;
                            // Get price for shift if set, else use day_type
                            $timePricePerHourSplit = $pricePerHour / 2;
                            if (!empty($time['shift_id'])) {
                                // Get the specific shift's pricing
                                $timeStartHour = date('H', strtotime($time['start_time']));
                                if ($timeStartHour >= 6 && $timeStartHour < 16) {
                                    $timeShiftType = 'morning';
                                } elseif ($timeStartHour >= 16 && $timeStartHour < 18) {
                                    $timeShiftType = 'afternoon';
                                } else {
                                    $timeShiftType = 'night';
                                }

                                $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                                $timeSpecificPrice = $setting->getValue($timePriceKey);
                                if (!empty($timeSpecificPrice)) {
                                    if ($bookingCurrency === 'riel') {
                                        $timeSpecificPrice *= $exchangeRate;
                                    }
                                    $timePricePerHourSplit = $timeSpecificPrice / 2;
                                }
                            }
                            $timePriceSplit = $timePricePerHourSplit * $durationHours;
                            $timeDescSplit = htmlspecialchars($tableName) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . date('g:i A', $start) . ' - ' . date('g:i A', $end);
                            if (!empty($time['shift_name'])) {
                                $timeDescSplit .= ' (' . $time['shift_name'] . ')';
                            }
                            $timeDescSplit .= ' (ម៉ោងបន្ថែម)';
                            $timeQuantitySplit = formatHours($durationHours);
                        ?>
                        <tr>
                            <td><?php echo $timeDescSplit; ?></td>
                            <td><?php echo $timeQuantitySplit; ?></td>
                            <td><?php echo '$' . number_format($timePriceSplit, 2); ?></td>
                            <td><?php echo '$' . number_format($timePriceSplit, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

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
            $splitTotalAmount = ($tablePrice / 2) + $pos2Total;
            $exchangeRate = $setting->getValue('exchange_rate') ?? 4000; 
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
                    $thirdTotalAmount = $tablePrice / 2 + $pos3Total;
                    if (!empty($sales)):
                        foreach ($sales as $sale):
                            // Compute accurate price minute by minute (same as receipt-1)
                            $startTs = strtotime($sale['start_time']);
                            $durMin = intval($sale['duration_minutes'] ?? 0);
                            $endTs = $startTs + ($durMin * 60);
                            
                            $tableNumber = $sale['table_number'] ?? 1;
                            $tableType = 'small';
                            $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                            $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                            $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                            $smallList = array_map('intval', explode(',', $smallNumbers));
                            $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                            $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                            if (in_array($tableNumber, $bigBackList)) $tableType = 'big_back';
                            else if (in_array($tableNumber, $bigFrontList)) $tableType = 'big_front';
                            
                            $dayType = $sale['day_type'] ?? 'normal';
                            $dayTypeStr = ($dayType === 'holiday') ? 'weekend' : $dayType;
                            $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                            $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
                            
                            $computedPrice = 0;
                            $curTime = $startTs;
                            while ($curTime < $endTs) {
                                $hour = intval(date('H', $curTime));
                                $currentShiftType = 'morning';
                                if ($hour >= 6 && $hour < 16) {
                                    $currentShiftType = 'morning';
                                } else if ($hour >= 16 && $hour < 18) {
                                    $currentShiftType = 'afternoon';
                                } else {
                                    $currentShiftType = 'night';
                                }
                                $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $currentShiftType;
                                $pricePerHour = $setting->getValue($priceKey);
                                if (empty($pricePerHour)) {
                                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                    $basePrice = $setting->getValue($basePriceKey);
                                    if (empty($basePrice)) {
                                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                        $basePrice = ($dayType === 'weekend') ? $weekendPrice : (($dayType === 'holiday') ? $holidayPrice : $normalPrice);
                                    }
                                    $shiftMultiplier = ($currentShiftType === 'afternoon') ? 1.5 : (($currentShiftType === 'night') ? 2.0 : 1.0);
                                    $pricePerHour = $basePrice * $shiftMultiplier;
                                }
                                if ($bookingCurrency === 'riel') {
                                    $pricePerHour *= $exchangeRate;
                                }
                                $computedPrice += $pricePerHour / 60;
                                $curTime += 60;
                            }
                            $computedPrice = max(0, $computedPrice - floatval($sale['discount'] ?? 0));
                            
                            // Build description with time range from sale
                            $timeRange = date('g:i A', $startTs) . ' - ' . date('g:i A', $endTs);
                            $description = htmlspecialchars($tableName) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . $timeRange;
                            $quantity = formatHours($durMin / 60);
                            $price = '$' . number_format($computedPrice / 2, 2);
                            $subtotal = '$' . number_format($computedPrice / 2, 2);
                    ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $price; ?></td>
                            <td><?php echo $subtotal; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <?php
                        // Original table time
                        $originalPriceThird = $originalPrice / 2;
                        $priceStrThird = '$' . number_format($originalPriceThird, 2);
                        ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $priceStrThird; ?></td>
                            <td><?php echo '$' . number_format($originalPriceThird, 2); ?></td>
                        </tr>
                        <?php
                        // Added times - recalculate for each
                        foreach ($tableTimes as $time):
                            $start = strtotime($time['start_time']);
                            $end = strtotime($time['end_time']);
                            $durationMinutes = round(($end - $start) / 60);
                            $durationHours = $durationMinutes / 60;
                            // Get price for shift if set, else use day_type
                            $timePricePerHourThird = $pricePerHour / 2;
                            if (!empty($time['shift_id'])) {
                                // Get the specific shift's pricing
                                $timeStartHour = date('H', strtotime($time['start_time']));
                                if ($timeStartHour >= 6 && $timeStartHour < 16) {
                                    $timeShiftType = 'morning';
                                } elseif ($timeStartHour >= 16 && $timeStartHour < 18) {
                                    $timeShiftType = 'afternoon';
                                } else {
                                    $timeShiftType = 'night';
                                }

                                $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                                $timeSpecificPrice = $setting->getValue($timePriceKey);
                                if (!empty($timeSpecificPrice)) {
                                    if ($bookingCurrency === 'riel') {
                                        $timeSpecificPrice *= $exchangeRate;
                                    }
                                    $timePricePerHourThird = $timeSpecificPrice / 2;
                                }
                            }
                            $timePriceThird = $timePricePerHourThird * $durationHours;
                            $timeDescThird = htmlspecialchars($tableName) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . date('g:i A', $start) . ' - ' . date('g:i A', $end);
                            if (!empty($time['shift_name'])) {
                                $timeDescThird .= ' (' . $time['shift_name'] . ')';
                            }
                            $timeDescThird .= ' (ម៉ោងបន្ថែម)';
                            $timeQuantityThird = formatHours($durationHours);
                        ?>
                        <tr>
                            <td><?php echo $timeDescThird; ?></td>
                            <td><?php echo $timeQuantityThird; ?></td>
                            <td><?php echo '$' . number_format($timePriceThird, 2); ?></td>
                            <td><?php echo '$' . number_format($timePriceThird, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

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
            $thirdTotalAmount = ($tablePrice / 2) + $pos3Total;
            $exchangeRate = $setting->getValue('exchange_rate') ?? 4000; 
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