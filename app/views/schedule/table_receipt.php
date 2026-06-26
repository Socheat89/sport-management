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
            .no-print {
                display: none;
            }
            body {
                print-color-adjust: exact;
                margin: 0;
                padding: 2mm;
            }
            .receipt-container {
                box-shadow: none;
                border: 1px solid #000;
            }
        }
        .receipt-container {
            width: 80mm;
            margin: 0 auto;
            background: white;
            border: 1px solid #ddd;
            padding: 5mm;
            font-size: 10px;
        }
        .header-section {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header-section h1 {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
        }
        .header-section p {
            margin: 2px 0;
            font-size: 10px;
        }
        .info-section {
            margin-bottom: 15px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 10px;
        }
        .table-section {
            margin-bottom: 15px;
        }
        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .receipt-table th, .receipt-table td {
            border: 1px solid #000;
            padding: 2px;
            text-align: left;
        }
        .receipt-table th {
            background: #f0f0f0;
            font-weight: bold;
        }
        .total-section {
            border-top: 1px solid #000;
            padding-top: 10px;
            text-align: right;
            font-weight: bold;
        }
        .footer-section {
            text-align: center;
            margin-top: 10px;
            font-size: 10px;
        }
        .qr-box {
            display: inline-block;
            margin: 6px;
            text-align: center;
        }
        .qr-img {
            width: 120px;
            height: 120px;
            border: none;
            padding: 0;
            background: transparent;
        }
    </style>
</head>
<body class="bg-gray-100 p-6">
    <div class="receipt-container no-print" id="receipt-1">
        <!-- Header Section -->
        <div class="header-section">
            <h1><?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management'); ?></h1>
            <p>ទីតាំងហាង: ភ្នំពេញ, កម្ពុជា</p>
            <p>លេខទូរសព្ទ: +855 12 345 678</p>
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
                <span><?php echo htmlspecialchars($_SESSION['schedule_session']['opener'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-row">
                <span>ម៉ោងលេង:</span>
                <span><?php 
                    $start = strtotime($table['start_time']);
                    if ($start == 0) {
                        $start = strtotime('12:00:00'); // Default to 12:00 if not set
                    }
                    if (!empty($table['duration_hours'])) {
                        // Booked table
                        $end = $start + ($table['duration_hours'] * 3600);
                    } else {
                        // Scheduled table
                        $end = $start + ($table['minutes'] * 60);
                    }
                    echo date('g:i A', $start) . ' - ' . date('g:i A', $end);
                ?></span>
            </div>
            <div class="info-row">
                <span>កាលបរិច្ឆេទ:</span>
                <span><?php echo date('d/m/Y'); ?></span>
            </div>
        </div>

        <?php
        // Get table name from settings
        require_once dirname(dirname(__DIR__)) . '/models/Setting.php';
        $setting = new Setting();
        $tableNumber = $table['table_number'] ?? $table['id'];
        $tableNameFromSettings = $setting->getValue('table_name_' . $tableNumber) ?: 'Table ' . $tableNumber;

        // Get table times
        require_once dirname(dirname(__DIR__)) . '/models/GameTable.php';
        $tableModel = new GameTable();
        $tableTimes = $tableModel->getTableTimes($table['id']);
        $timeStr = '';
        if (!empty($tableTimes)) {
            $timeStr = implode(', ', array_map(function($t) { 
                $time = date('H:i', strtotime($t['start_time'])) . '-' . date('H:i', strtotime($t['end_time']));
                if (!empty($t['shift_name'])) {
                    $time .= ' (' . $t['shift_name'] . ')';
                }
                return $time;
            }, $tableTimes)) . ' ';
        }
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
                            $description = htmlspecialchars($tableNameFromSettings) . ' - ' . ucfirst(htmlspecialchars($table['day_type']));
                            $quantity = number_format($sale['duration_minutes'] / 60, 1) . 'h';
                            $price = '$' . number_format($sale['price_per_hour'], 2);
                            $subtotal = '$' . number_format($sale['total_price'], 2);
                            $tableCharges += $sale['total_price'];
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
                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour');
                        if (empty($normalPrice)) $normalPrice = '5.00';
                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour');
                        if (empty($weekendPrice)) $weekendPrice = '6.00';
                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour');
                        if (empty($holidayPrice)) $holidayPrice = '8.00';
                        if ($bookingCurrency === 'riel') {
                            $normalPrice *= $exchangeRate;
                            $weekendPrice *= $exchangeRate;
                            $holidayPrice *= $exchangeRate;
                        }
                        $pricePerHour = $table['day_type'] === 'weekend' ? $weekendPrice : ($table['day_type'] === 'holiday' ? $holidayPrice : $normalPrice);

                        // Get shift price
                        $shiftPrice = 0;
                        if (!empty($table['shift_id'])) {
                            $shiftPrice = $setting->getValue('shift_price_' . $table['shift_id']);
                            if (empty($shiftPrice)) $shiftPrice = 0;
                            if ($bookingCurrency === 'riel') {
                                $shiftPrice *= $exchangeRate;
                            }
                        }

                        // Calculate price per hour
                        $dayTypePrice = 0;
                        if ($table['day_type'] === 'weekend') {
                            $dayTypePrice = $weekendPrice;
                        } elseif ($table['day_type'] === 'holiday') {
                            $dayTypePrice = $holidayPrice;
                        }
                        $pricePerHour = $shiftPrice + $dayTypePrice;

                        // Original table time
                        $originalStart = strtotime($table['start_time']);
                        $originalEnd = $originalStart + ($table['minutes'] * 60);
                        $originalDurationHours = $table['minutes'] / 60;
                        $originalPrice = $pricePerHour * $originalDurationHours;
                        $description = htmlspecialchars($tableNameFromSettings) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . date('H:i', $originalStart) . '-' . date('H:i', $originalEnd);
                        $quantity = number_format($originalDurationHours, 1) . 'h';
                        $priceStr = '$' . number_format($pricePerHour, 2);
                        $subtotal = '$' . number_format($originalPrice, 2);
                            $tableCharges += $originalPrice;
                        ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $priceStr; ?></td>
                            <td><?php echo $subtotal; ?></td>
                        </tr>
                        <?php
                        // Added times
                        foreach ($tableTimes as $time):
                            $start = strtotime($time['start_time']);
                            $end = strtotime($time['end_time']);
                            $durationMinutes = round(($end - $start) / 60);
                            $durationHours = $durationMinutes / 60;
                            // Get price for shift if set, else use day_type
                            $timePricePerHour = $pricePerHour;
                            if (!empty($time['shift_id'])) {
                                $timeShiftPrice = $setting->getValue('shift_price_' . $time['shift_id']);
                                if (!empty($timeShiftPrice)) {
                                    $timeShiftPrice = floatval($timeShiftPrice);
                                    if ($bookingCurrency === 'riel') {
                                        $timeShiftPrice *= $exchangeRate;
                                    }
                                    $timePricePerHour = $timeShiftPrice + $dayTypePrice;
                                }
                            }
                            $timePrice = $timePricePerHour * $durationHours;
                            $timeDesc = htmlspecialchars($tableNameFromSettings) . ' - ' . ucfirst(htmlspecialchars($table['day_type'])) . ' ' . date('H:i', $start) . '-' . date('H:i', $end);
                            if (!empty($time['shift_name'])) {
                                $timeDesc .= ' (' . $time['shift_name'] . ')';
                            }
                            $timeDesc .= ' (ម៉ោងបន្ថែម)';
                            $timeQuantity = number_format($durationHours, 1) . 'h';
                            $timeSubtotal = '$' . number_format($timePrice, 2);
                            $tableCharges += $timePrice;
                        ?>
                        <tr>
                            <td><?php echo $timeDesc; ?></td>
                            <td><?php echo $timeQuantity; ?></td>
                            <td><?php echo '$' . number_format($timePricePerHour, 2); ?></td>
                            <td><?php echo $timeSubtotal; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php $tableTotal = $tableCharges; ?>

                    <?php if (!empty($posTransactions)): ?>
                        <?php
                        $groupedPos = [];
                        foreach ($posTransactions as $pos) {
                            $receipt = $pos['receipt_number'];
                            if (!isset($groupedPos[$receipt])) $groupedPos[$receipt] = [];
                            $groupedPos[$receipt][] = $pos;
                        }
                        foreach ($groupedPos as $receiptNum => $transactions): ?>
                        <tr><td colspan="4" style="text-align:center; font-weight:bold; border-top: 1px solid #000;">Receipt <?php echo $receiptNum; ?> - បង្កាន់ដៃលេខ <?php echo $receiptNum; ?></td></tr>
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
        $combinedTotal = $tableCharges + $posTotal; ?>

        <!-- Total Section -->
        <div class="total-section">
            <div>សរុប: $<?php echo number_format($combinedTotal, 2); ?></div>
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
                    <?php if (!empty($qr['name'])): ?><div style="font-size:10px;margin-top:4px;"><?php echo htmlspecialchars($qr['name']); ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="text-center mt-4 no-print">
            <button onclick="printReceipt('receipt-1')" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                <i class="fas fa-print mr-2"></i>Print Receipt 1
            </button>
            <button onclick="window.close()" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 ml-2">
                Close
            </button>
        </div>
    </div>

    <!-- Split Receipt -->
    <div class="receipt-container mt-8" id="receipt-2">
        <!-- Header Section -->
        <div class="header-section">
            <h1>Happy Sport</h1>
            <p>ទីតាំងហាង: ភ្នំពេញ, កម្ពុជា</p>
            <p>លេខទូរសព្ទ: +855 12 345 678</p>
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
                <span><?php echo htmlspecialchars($_SESSION['schedule_session']['opener'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-row">
                <span>ម៉ោងលេង:</span>
                <span><?php 
                    $start = strtotime($table['start_time']);
                    if ($start == 0) {
                        $start = strtotime('12:00:00'); // Default to 12:00 if not set
                    }
                    if (!empty($table['duration_hours'])) {
                        // Booked table
                        $end = $start + ($table['duration_hours'] * 3600);
                    } else {
                        // Scheduled table
                        $end = $start + ($table['minutes'] * 60);
                    }
                    echo date('g:i A', $start) . ' - ' . date('g:i A', $end);
                ?></span>
            </div>
            <div class="info-row">
                <span>កាលបរិច្ឆេទ:</span>
                <span><?php echo date('d/m/Y'); ?></span>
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
                            $description = htmlspecialchars($tableNameFromSettings) . ' - ' . ucfirst(htmlspecialchars($table['day_type']));
                            $quantity = number_format($sale['duration_minutes'] / 60, 1) . 'h';
                            $price = '$' . number_format($sale['price_per_hour'] / 2, 2);
                            $subtotal = '$' . number_format($sale['total_price'] / 2, 2);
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
                        $priceStrSplit = '$' . number_format($pricePerHour / 2, 2);
                        ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $priceStrSplit; ?></td>
                            <td><?php echo '$' . number_format($originalPriceSplit, 2); ?></td>
                        </tr>
                        <?php
                        // Added times
                        foreach ($tableTimes as $time):
                            $timePriceSplit = $timePrice / 2;
                            $timePricePerHourSplit = $timePricePerHour / 2;
                        ?>
                        <tr>
                            <td><?php echo $timeDesc; ?></td>
                            <td><?php echo $timeQuantity; ?></td>
                            <td><?php echo '$' . number_format($timePricePerHourSplit, 2); ?></td>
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
            <?php $splitTotalAmount = ($tableTotal / 2) + $pos2Total; ?>
            <div>សរុប: $<?php echo number_format($splitTotalAmount, 2); ?></div>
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
                    <?php if (!empty($qr['name'])): ?><div style="font-size:10px;margin-top:4px;"><?php echo htmlspecialchars($qr['name']); ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Footer Section -->
        <div class="footer-section">
            <p>សូមអរគុណសម្រាប់ការប្រើប្រាស់សេវាកម្មរប់យើង!</p>
            <p>Thank you for using our service!</p>
        </div>

        <div class="text-center mt-4 no-print">
            <button onclick="printReceipt('receipt-2')" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                <i class="fas fa-print mr-2"></i>Print Receipt 2
            </button>
        </div>
    </div>

    <!-- Third Receipt -->
    <div class="receipt-container mt-8" id="receipt-3">
        <!-- Header Section -->
        <div class="header-section">
            <h1>Happy Sport</h1>
            <p>ទីតាំងហាង: ភ្នំពេញ, កម្ពុជា</p>
            <p>លេខទូរសព្ទ: +855 12 345 678</p>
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
                <span><?php echo htmlspecialchars($_SESSION['schedule_session']['opener'] ?? 'N/A'); ?></span>
            </div>
            <div class="info-row">
                <span>ម៉ោងលេង:</span>
                <span><?php 
                    $start = strtotime($table['start_time']);
                    if ($start == 0) {
                        $start = strtotime('12:00:00'); // Default to 12:00 if not set
                    }
                    if (!empty($table['duration_hours'])) {
                        // Booked table
                        $end = $start + ($table['duration_hours'] * 3600);
                    } else {
                        // Scheduled table
                        $end = $start + ($table['minutes'] * 60);
                    }
                    echo date('g:i A', $start) . ' - ' . date('g:i A', $end);
                ?></span>
            </div>
            <div class="info-row">
                <span>កាលបរិច្ឆេទ:</span>
                <span><?php echo date('d/m/Y'); ?></span>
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
                    $thirdTotalAmount = $tableTotal / 2 + $pos3Total;
                    if (!empty($sales)):
                        foreach ($sales as $sale):
                            $description = htmlspecialchars($tableNameFromSettings) . ' - ' . ucfirst(htmlspecialchars($table['day_type']));
                            $quantity = number_format($sale['duration_minutes'] / 60, 1) . 'h';
                            $price = '$' . number_format($sale['price_per_hour'] / 2, 2);
                            $subtotal = '$' . number_format($sale['total_price'] / 2, 2);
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
                        $priceStrThird = '$' . number_format($pricePerHour / 2, 2);
                        ?>
                        <tr>
                            <td><?php echo $description; ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo $priceStrThird; ?></td>
                            <td><?php echo '$' . number_format($originalPriceThird, 2); ?></td>
                        </tr>
                        <?php
                        // Added times
                        foreach ($tableTimes as $time):
                            $timePriceThird = $timePrice / 2;
                            $timePricePerHourThird = $timePricePerHour / 2;
                        ?>
                        <tr>
                            <td><?php echo $timeDesc; ?></td>
                            <td><?php echo $timeQuantity; ?></td>
                            <td><?php echo '$' . number_format($timePricePerHourThird, 2); ?></td>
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
            <?php $thirdTotalAmount = ($tableTotal / 2) + $pos3Total; ?>
            <div>សរុប: $<?php echo number_format($thirdTotalAmount, 2); ?></div>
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
                    <?php if (!empty($qr['name'])): ?><div style="font-size:10px;margin-top:4px;"><?php echo htmlspecialchars($qr['name']); ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Footer Section -->
        <div class="footer-section">
            <p>សូមអរគុណសម្រាប់ការប្រើប្រាស់សេវាកម្មរប់យើង!</p>
            <p>Thank you for using our service!</p>
        </div>

        <div class="text-center mt-4 no-print">
            <button onclick="printReceipt('receipt-3')" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                <i class="fas fa-print mr-2"></i>Print Receipt 3
            </button>
        </div>
    </div>
</body>
<script>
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