<?php include __DIR__ . '/../header.php'; ?>
<?php
function formatHours($hours) {
    $totalMinutes = (int) round($hours * 60);
    $h = intdiv($totalMinutes, 60);
    $m = $totalMinutes % 60;
    if ($m === 0) {
        return $h . 'h';
    }
    return $h . 'h' . $m;
}
?>

<!-- Main Title -->
<div class="bg-gradient-to-r from-purple-600 to-blue-600 text-white py-4 px-6 mb-6">
    <div class="text-center">
        <h1 class="text-3xl font-bold">ការគ្រប់គ្រងកីឡា</h1>
        <p class="text-purple-100 mt-2">Sports Management System</p>
    </div>
</div>

<?php
// Get price settings for display
if (!class_exists('Setting')) {
    require_once __DIR__ . '/../models/Setting.php';
}
$setting = new Setting();
$bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
$exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
$normalPricePerHour = $setting->getValue('table_booking_price_normal_per_hour');
if (empty($normalPricePerHour)) $normalPricePerHour = '5.00';
$weekendPricePerHour = $setting->getValue('table_booking_price_weekend_per_hour');
if (empty($weekendPricePerHour)) $weekendPricePerHour = '6.00';
$holidayPricePerHour = $setting->getValue('table_booking_price_holiday_per_hour');
if (empty($holidayPricePerHour)) $holidayPricePerHour = '8.00';
if ($bookingCurrency === 'riel') {
    $normalPricePerHour *= $exchangeRate;
    $weekendPricePerHour *= $exchangeRate;
    $holidayPricePerHour *= $exchangeRate;
}
$currencySymbol = $bookingCurrency === 'riel' ? '៛' : '$';
$prices = [
    'normal' => $normalPricePerHour,
    'weekend' => $weekendPricePerHour,
    'holiday' => $holidayPricePerHour
];

// Build a prices matrix per table type / day type / shift type for JS consumption
$pricesByType = [];
$tableTypes = ['small', 'big_back', 'big_front'];
$dayTypes = ['normal', 'weekend']; // holiday maps to weekend
$shiftTypes = ['morning', 'afternoon', 'night'];
foreach ($tableTypes as $t) {
    foreach ($dayTypes as $d) {
        foreach ($shiftTypes as $s) {
            $key = 'table_price_' . $t . '_' . $d . '_' . $s;
            $price = $setting->getValue($key);
            if (!empty($price)) {
                $priceVal = floatval($price);
            } else {
                // fallback to base booking prices
                $basePriceKey = 'table_price_' . $t . '_' . $d . '_morning';
                $basePrice = $setting->getValue($basePriceKey);
                if (empty($basePrice)) {
                    $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                    $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                    $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                    $basePrice = ($d === 'weekend') ? $weekendPrice : $normalPrice;
                }
                $shiftMultiplier = 1.0;
                if ($s === 'afternoon') $shiftMultiplier = 1.5;
                elseif ($s === 'night') $shiftMultiplier = 2.0;
                $priceVal = floatval($basePrice) * $shiftMultiplier;
            }
            // Apply currency conversion if needed
            if ($bookingCurrency === 'riel') {
                $priceVal *= $exchangeRate;
            }
            $pricesByType[$t][$d][$s] = $priceVal;
        }
    }
}

// Get table images and names
$defaultTableImage = $setting->getValue('default_table_image') ?? 'https://i.ibb.co/ZRrTd8F2/image-2025-11-24-16-40-45.png';
$tableImages = [];
$tableNames = [];
$maxTable = 9;
for ($i = 1; $i <= 20; $i++) { // Allow up to 20
    $name = $setting->getValue('table_name_' . $i);
    if (!empty($name) || $i <= 9) {
        $tableImages[$i] = $defaultTableImage;
        $tableNames[$i] = $name ?: 'Table ' . $i;
        $maxTable = max($maxTable, $i);
    }
}

// Get used table numbers
$usedNumbers = array_column($tables, 'table_number');

// Include GameTable model for table times
require_once dirname(dirname(__DIR__)) . '/models/GameTable.php';
$tableModel = new GameTable();

// Get sales data for display
require_once dirname(dirname(__DIR__)) . '/models/TableSale.php';
$tableSaleModel = new TableSale();
$todayTotalSales = $tableSaleModel->getTodayTotal();
$currentShiftSales = 0;
$yesterday = date('Y-m-d', strtotime('-1 day'));

// Aggregate yesterday's sales manually from getAll()
if (is_object($tableSaleModel) && is_callable([$tableSaleModel, 'getAll'])) {
    $allSales = $tableSaleModel->getAll();
    foreach ($allSales as $s) {
        // Prefer stop_time if available, otherwise created_at
        $dt = $s['stop_time'] ?? $s['created_at'] ?? null;
        if ($dt) {
            $saleDate = date('Y-m-d', strtotime($dt));
            if ($saleDate === $yesterday) {
                // Sum total price (or fallback keys) safely
                $currentShiftSales += floatval($s['total_price'] ?? $s['amount'] ?? 0);
            }
        }
    }
}

// Get recent sales (last 5)
$recentSales = $tableSaleModel->getAll();
$recentSales = array_slice($recentSales, 0, 5);

?>

<?php $sessionOpenedAt = isset($_SESSION['schedule_session']) ? strtotime($_SESSION['schedule_session']['opened_at']) : null; ?>

<?php if (isset($_SESSION['schedule_session']) && !isset($_SESSION['schedule_session']['closed_at'])): ?>
<div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-6 rounded-xl shadow-lg mb-6 text-white">
    <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center">
        <div class="flex-1">
            <div class="flex items-center mb-4">
                <i class="fas fa-clock text-2xl mr-3 text-blue-200"></i>
                <h3 class="text-xl font-bold"><?php echo __('វេនបច្ចុប្បន្ន'); ?></h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('កីឡា'); ?></div>
                    <div class="font-semibold text-lg"><?php echo htmlspecialchars($_SESSION['schedule_session']['sport_type']); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('វេន'); ?></div>
                    <div class="font-semibold text-lg">
                        <?php
                        $currentHour = date('H');
                        if ($currentHour >= 6 && $currentHour < 16) {
                            echo __('ព្រឹក');
                        } elseif ($currentHour >= 16 && $currentHour < 18) {
                            echo __('រសៀល');
                        } else {
                            echo __('យប់');
                        }
                        ?>
                    </div>
                    <div class="text-sm opacity-80"><?php echo htmlspecialchars($_SESSION['schedule_session']['shift_start'] ?? ''); ?> - <?php echo htmlspecialchars($_SESSION['schedule_session']['shift_end'] ?? ''); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('បានបើកដោយ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo htmlspecialchars($_SESSION['schedule_session']['opener']); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('បានបើកនៅ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo date('d-m-Y h:i A', strtotime($_SESSION['schedule_session']['opened_at'])); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('ពេលវេលាកន្លងផុត'); ?></div>
                    <div class="font-semibold text-lg" id="session-timer">00:00:00</div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3 flex items-center justify-center">
                    <button onclick="openCloseSessionModal()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold transition duration-200 shadow-md">
                        <i class="fas fa-times mr-2"></i><?php echo __('បិទវេន'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['schedule_session']) && isset($_SESSION['schedule_session']['closed_at'])): ?>
<div class="bg-gradient-to-r from-red-500 to-pink-600 p-6 rounded-xl shadow-lg mb-6 text-white">
    <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center">
        <div class="flex-1">
            <div class="flex items-center mb-4">
                <i class="fas fa-lock text-2xl mr-3 text-red-200"></i>
                <h3 class="text-xl font-bold"><?php echo __('វេនបានបិទ'); ?></h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('កីឡា'); ?></div>
                    <div class="font-semibold text-lg"><?php echo htmlspecialchars($_SESSION['schedule_session']['sport_type']); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('វេន'); ?></div>
                    <div class="font-semibold text-lg">
                        <?php
                        $currentHour = date('H');
                        if ($currentHour >= 6 && $currentHour < 16) {
                            echo __('ព្រឹក');
                        } elseif ($currentHour >= 16 && $currentHour < 18) {
                            echo __('រសៀល');
                        } else {
                            echo __('យប់');
                        }
                        ?>
                    </div>
                    <div class="text-sm opacity-80"><?php echo htmlspecialchars($_SESSION['schedule_session']['shift_start'] ?? ''); ?> - <?php echo htmlspecialchars($_SESSION['schedule_session']['shift_end'] ?? ''); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('បានបើកដោយ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo htmlspecialchars($_SESSION['schedule_session']['opener']); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('បានបើកនៅ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo date('d-m-Y h:i A', strtotime($_SESSION['schedule_session']['opened_at'])); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('បានបិទដោយ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo htmlspecialchars($_SESSION['schedule_session']['closed_by']); ?></div>
                </div>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('បានបិទនៅ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo date('d-m-Y h:i A', strtotime($_SESSION['schedule_session']['closed_at'])); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!isset($_SESSION['schedule_session']) || isset($_SESSION['schedule_session']['closed_at'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add focus to first select when modal is opened
    // Removed auto show
});

function openSessionModal() {
    const modal = document.getElementById('open-session-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.opacity = '0';
    modal.querySelector('.transform').style.transform = 'scale(0.9)';

    // Animate in
    setTimeout(() => {
        modal.style.transition = 'opacity 0.3s ease-out';
        modal.style.opacity = '1';
        modal.querySelector('.transform').style.transition = 'transform 0.3s ease-out';
        modal.querySelector('.transform').style.transform = 'scale(1)';
    }, 100);

    // Add focus to first select
    const firstSelect = modal.querySelector('select[name="sport_type"]');
    if (firstSelect) {
        setTimeout(() => firstSelect.focus(), 500);
    }
}
</script>

<div class="bg-white p-6 rounded-lg shadow mb-6 text-center">
    <h2 class="text-lg font-semibold mb-4"><?php echo __('មិនទាន់បានបើកវេន'); ?></h2>
    <p class="text-gray-600 mb-4"><?php echo __('អ្នកត្រូវបើកវេនសិន ដើម្បីគ្រប់គ្រងតារាងកីឡា'); ?></p>
    <button onclick="openSessionModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"><?php echo __('បើកវេន'); ?></button>
</div>
<?php endif; ?>

<!-- Sales Summary Section -->
<div class="bg-gradient-to-r from-green-500 to-emerald-600 p-6 rounded-xl shadow-lg mb-6 text-white">
    <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center">
        <div class="flex-1">
            <div class="flex items-center mb-4">
                <i class="fas fa-chart-line text-2xl mr-3 text-green-200"></i>
                <h3 class="text-xl font-bold"><?php echo __('សង្ខេបការលក់'); ?></h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('ការលក់សរុបថ្ងៃនេះ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo $currencySymbol . number_format($todayTotalSales, 2); ?></div>
                </div>
                <?php if (isset($_SESSION['schedule_session'])): ?>
                <div class="bg-white bg-opacity-20 rounded-lg p-3">
                    <div class="text-sm opacity-80"><?php echo __('ការលក់វេនម្សិលមិញ'); ?></div>
                    <div class="font-semibold text-lg"><?php echo $currencySymbol . number_format($currentShiftSales, 2); ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Sales Section -->
<?php if (!empty($recentSales)): ?>
<div class="bg-white p-6 rounded-lg shadow mb-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold cursor-pointer hover:text-blue-600 hover:scale-105 transition-all duration-200 animate-pulse" onclick="toggleRecentSales()"><?php echo __('ការលក់ថ្មីៗ'); ?></h2>
        <div class="flex items-center gap-3">
            <button id="toggle-recent-sales" class="text-gray-600 hover:text-gray-800 text-sm font-medium flex items-center transition-colors duration-200">
                <i class="fas fa-eye mr-1"></i>
                <span id="toggle-text"><?php echo __('បង្ហាញ'); ?></span>
            </button>
            <a href="?action=sale_report" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                <?php echo __('មើលទាំងអស់'); ?> <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
    <div id="recent-sales-content" class="overflow-x-auto" style="display: none;">
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-50">
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('តារាង'); ?></th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('រយៈពេល'); ?></th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('តម្លៃ'); ?></th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('ពេលវេលា'); ?></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($recentSales as $sale): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                        <?php echo htmlspecialchars($sale['table_name'] ?? 'N/A'); ?>
                    </td>
                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                        <?php
                        $duration = intval($sale['duration_minutes'] ?? 0);
                        if ($duration % 60 == 0 && $duration > 0) {
                            $hours = $duration / 60;
                            echo $hours . ' hour' . ($hours > 1 ? 's' : '');
                        } else {
                            echo $duration . ' min';
                        }
                        ?>
                    </td>
                    <td class="px-4 py-2 whitespace-nowrap text-sm font-medium text-green-600">
                        <?php echo $currencySymbol . number_format($sale['total_price'] ?? 0, 2); ?>
                    </td>
                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">
                        <?php echo formatDisplayDateTime($sale['stop_time'] ?? ($sale['created_at'] ?? null), $sale['created_at'] ?? null, 'd-m-Y h:i A'); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == '1'): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
    <strong><?php echo __('កំហុស'); ?>:</strong> <?php echo __('សូមជ្រើសរើសប្រភេទវេន'); ?>
</div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == '2'): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
    <strong><?php echo __('កំហុស'); ?>:</strong> <?php echo __('មិនអាចបើកវេនបានទេ។ សូមពិនិត្យជ្រើសរើសវេន និងព្យាយាមម្តងទៀត'); ?>
</div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == '3'): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
    <strong><?php echo __('កំហុស'); ?>:</strong> <?php echo __('ពេលវេលាវេនព្រឹកត្រូវតែស្ថិតនៅចន្លោះ 6:00 ដល់ 16:00'); ?>
</div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == '4'): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
    <strong><?php echo __('កំហុស'); ?>:</strong> <?php echo __('ពេលវេលាវេនរសៀលត្រូវតែស្ថិតនៅចន្លោះ 16:00 ដល់ 18:00'); ?>
</div>
<?php endif; ?>

        <?php if (!empty($tables)): ?>
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-lg font-semibold mb-4"><?php echo __('បញ្ចីតារាង'); ?></h2>
            
            <?php
            // Separate tables into active and inactive
            $activeTables = [];
            $inactiveTables = [];
            foreach ($tables as $t) {
                if (!empty($t['booked_by']) || $t['is_running']) {
                    $activeTables[] = $t;
                } else {
                    $inactiveTables[] = $t;
                }
            }
            ?>
            
            <!-- Active Tables Section -->
            <?php if (!empty($activeTables)): ?>
            <div class="mb-6">
                <div class="my-6 flex items-center justify-center gap-4" role="separator" aria-orientation="horizontal" aria-label="<?php echo __('តារាងសកម្ម'); ?>">
                    <div class="flex-1 h-px bg-gradient-to-r from-transparent via-green-200 to-transparent" aria-hidden="true"></div>

                    <div class="inline-flex items-center gap-3 px-3">
                        <div class="flex items-center justify-center bg-white rounded-full p-2 shadow-md ring-1 ring-green-50">
                            <i class="fas fa-table-tennis text-green-600"></i>
                        </div>
                        <div class="text-center">
                            <div class="text-sm font-semibold text-green-700 leading-tight"><?php echo __('តារាងសកម្ម'); ?></div>
                            <div class="text-xs text-green-400"><?php echo count($activeTables) . ' ' . __('តារាង'); ?></div>
                        </div>
                    </div>

                    <div class="flex-1 h-px bg-gradient-to-l from-transparent via-green-200 to-transparent" aria-hidden="true"></div>
                </div>
                <h3 class="text-md font-semibold mb-3 text-green-600"><?php echo __('តារាងសកម្ម'); ?></h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($activeTables as $t): ?>
                        <?php
                        // Determine table type dynamically
                        $tableType = 'small';
                        $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                        $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                        $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                        
                        $smallList = array_map('intval', explode(',', $smallNumbers));
                        $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                        $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                        
                        $tableNumber = $t['table_number'] ?? 0;
                        $tableName = $t['name'] ?? '';
                        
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
                        $shiftType = $t['shift_type'] ?? '';
                        if (empty($shiftType)) {
                            $startHour = date('H', strtotime($t['start_time']));
                            if ($startHour >= 6 && $startHour < 16) {
                                $shiftType = 'morning';
                            } elseif ($startHour >= 16 && $startHour < 18) {
                                $shiftType = 'afternoon';
                            } else {
                                $shiftType = 'night';
                            }
                        }

                        // Get price per hour based on table type, day type, shift
                        $dayTypeStr = ($t['day_type'] === 'holiday') ? 'weekend' : $t['day_type'];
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
                                $basePrice = ($t['day_type'] === 'weekend') ? $weekendPrice : (($t['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                            }
                            
                            $shiftMultiplier = 1.0;
                            if ($shiftType === 'afternoon') {
                                $shiftMultiplier = 1.5;
                            } elseif ($shiftType === 'night') {
                                $shiftMultiplier = 2.0;
                            }
                            $pricePerHour = $basePrice * $shiftMultiplier;
                        }
                        
                        // Calculate original price accurately minute-by-minute across shift boundaries
                        $totalPrice = 0;
                        $currentTime = strtotime($t['start_time']);
                        $endTime = strtotime($t['start_time']) + (($t['minutes'] ?? 0) * 60);
                        while ($currentTime < $endTime) {
                            $hour = intval(date('H', $currentTime));
                            if ($hour >= 6 && $hour < 16) { $currentShiftType = 'morning'; }
                            elseif ($hour >= 16 && $hour < 18) { $currentShiftType = 'afternoon'; }
                            else { $currentShiftType = 'night'; }

                            $currentPriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $currentShiftType;
                            $currentPricePerHour = $setting->getValue($currentPriceKey);
                            if (empty($currentPricePerHour)) {
                                $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                $basePrice = $setting->getValue($basePriceKey);
                                if (empty($basePrice)) {
                                    $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                    $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                    $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                    $basePrice = ($t['day_type'] === 'weekend') ? $weekendPrice : (($t['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                                }
                                $shiftMultiplier = ($currentShiftType === 'afternoon') ? 1.5 : (($currentShiftType === 'night') ? 2.0 : 1.0);
                                $currentPricePerHour = $basePrice * $shiftMultiplier;
                            }
                            if ($bookingCurrency === 'riel') { $currentPricePerHour *= $exchangeRate; }
                            $totalPrice += $currentPricePerHour / 60;
                            $currentTime += 60;
                        }

                        // Get added times and calculate additional price
                        $tableTimes = $tableModel->getTableTimes($t['id']);
                        $additionalMinutes = 0;
                        $additionalPrice = 0;
                        foreach ($tableTimes as $time) {
                            $tstart = strtotime($time['start_time']);
                            $tend = strtotime($time['end_time']);
                            $durationMinutes = max(0, round(($tend - $tstart) / 60));
                            $additionalMinutes += $durationMinutes;
                            // Minute-by-minute accurate pricing for added time
                            $timeCurrentTime = $tstart;
                            $timeEndTime = $tend;
                            $timePrice = 0;
                            while ($timeCurrentTime < $timeEndTime) {
                                $timeHour = intval(date('H', $timeCurrentTime));
                                if ($timeHour >= 6 && $timeHour < 16) { $timeShiftType = 'morning'; }
                                elseif ($timeHour >= 16 && $timeHour < 18) { $timeShiftType = 'afternoon'; }
                                else { $timeShiftType = 'night'; }
                                $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                                $timePricePerHour = $setting->getValue($timePriceKey);
                                if (empty($timePricePerHour)) {
                                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                    $basePrice = $setting->getValue($basePriceKey);
                                    if (empty($basePrice)) {
                                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                        $basePrice = ($t['day_type'] === 'weekend') ? $weekendPrice : (($t['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                                    }
                                    $shiftMultiplier = ($timeShiftType === 'afternoon') ? 1.5 : (($timeShiftType === 'night') ? 2.0 : 1.0);
                                    $timePricePerHour = $basePrice * $shiftMultiplier;
                                }
                                if ($bookingCurrency === 'riel') { $timePricePerHour *= $exchangeRate; }
                                $timePrice += $timePricePerHour / 60;
                                $timeCurrentTime += 60;
                            }
                            $additionalPrice += $timePrice;
                        }
                        
                        $totalMinutes = $t['minutes'] + $additionalMinutes;
                        $originalPrice = $totalPrice;
                        $addedPrice = $additionalPrice;
                        $totalPrice = $originalPrice + $addedPrice;
                        $totalPrice = max(0, $totalPrice - floatval($t['discount'] ?? 0));
                        $originalPrice = max(0, $originalPrice - floatval($t['discount'] ?? 0));
                        $originalMinutes = $t['minutes'];
                        $addedMinutes = $additionalMinutes;
                        ?>
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow duration-200 table-item" data-id="<?= $t['id'] ?>" data-minutes="<?= intval($totalMinutes) ?>" data-start-time="<?= $t['start_time'] ?>" data-running="<?= $t['is_running'] ?>" data-status="<?= $t['status'] ?? 'available' ?>" data-table-number="<?= $tableNumber ?>" data-name="<?= htmlspecialchars($t['name']) ?>" data-sport-type="<?= htmlspecialchars($t['sport_type']) ?>" data-day-type="<?= htmlspecialchars($t['day_type']) ?>" data-shift-type="<?= htmlspecialchars($shiftType) ?>" data-table-type="<?= $tableType ?>" data-discount="<?= floatval($t['discount'] ?? 0) ?>">
                            <div class="mb-3">
                                <div class="font-semibold text-gray-800 text-lg flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-table-tennis mr-2 text-blue-500"></i>
                                        <?= htmlspecialchars($t['name']) ?> <span class="inline-block bg-indigo-100 text-indigo-800 text-xs px-2 py-1 rounded-full font-medium ml-2"><?php echo date('h:i A', strtotime($t['start_time'])); ?> - <?php echo date('h:i A', strtotime($t['start_time']) + $totalMinutes * 60); ?></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        
                                        <!-- Add time button -->
                                        <button class="add-time-btn text-green-600 hover:text-green-800 p-1 rounded transition-colors" data-id="<?= $t['id'] ?>" title="Add Time"><i class="fas fa-plus"></i></button>
                                        
                                        <?php if (!empty($t['booked_by']) || $t['is_running']): ?>
                                        <form method="post" action="?action=stop_table" class="inline" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-orange-600 hover:text-orange-800 p-1 rounded transition-colors" title="<?php echo __('បញ្ចប់តារាង'); ?>"><i class="fas fa-stop"></i> <?php echo __('បញ្ចប់'); ?></button>
                                        </form>
                                        <?php endif; ?>
                                    
                                    </div>
                                </div>
                                <div class="text-sm text-gray-600 mt-1"><?php echo __('ម៉ោង៖'); ?> <span class="text-green-600"><?php echo formatHours($originalMinutes / 60); ?></span> + <span class="text-blue-600"><?php echo formatHours($addedMinutes / 60); ?></span> = <span class="font-semibold"><?php echo formatHours($totalMinutes / 60); ?></span> | <?php echo __('ថ្ងៃ៖'); ?> <?= htmlspecialchars(ucfirst($t['day_type'])) ?></div>
                                <div class="text-sm text-green-700 font-medium mt-1"><?php echo __('តម្លៃសរុប៖'); ?> <span class="text-green-600"><?php echo $currencySymbol . number_format($originalPrice, 2); ?></span> + <span class="text-blue-600"><?php echo $currencySymbol . number_format($addedPrice, 2); ?></span> = <span class="font-bold"><?php echo $currencySymbol . number_format($totalPrice, 2); ?></span></div>
                                <?php if (($t['status'] ?? 'available') === 'booked'): ?>
                                    <div class="text-sm text-purple-700 mt-1"><?php echo __('បានកក់៖'); ?> <?= htmlspecialchars($t['booked_by'] ?? '') ?></div>
                                <?php endif; ?>
                            
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <!-- Start Booked button removed -->
                                </div>
                                <!-- Desktop actions -->
                                <div class="hidden md:flex items-center gap-2">
                                    
                                    <button class="table-edit-link text-blue-600 hover:text-blue-800 p-1 rounded transition-colors" data-id="<?= $t['id'] ?>" title="<?php echo __('កែសម្រួល'); ?>" type="button"><i class="fas fa-edit"></i></button>
                                    <form method="post" action="?action=duplicate_table" class="inline">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-purple-600 hover:text-purple-800 p-1 rounded transition-colors" title="<?php echo __('ចម្លងតារាង'); ?>"><i class="fas fa-copy"></i></button>
                                    </form>
                                    
                                    <a href="?action=print_table_receipt&id=<?= $t['id'] ?>" target="_blank" class="text-green-600 hover:text-green-800 p-1 rounded transition-colors" title="<?php echo __('ព្រីនបង្កាន់ដៃ'); ?>"><i class="fas fa-print"></i></a>
                                    <?php if (!empty($t['booked_by']) || $t['is_running'] || $_SESSION['user']['role'] === 'pos'): ?>
                                    <form method="post" action="?action=stop_table" class="inline" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-orange-600 hover:text-orange-800 p-1 rounded transition-colors" title="<?php echo __('Stop Table'); ?>"><i class="fas fa-stop"></i></button>
                                    </form>
                                    
                                    
                                    <?php endif; ?>
                                    <form method="post" action="?action=delete_table" onsubmit="return openDeleteModal(<?= $t['id'] ?>);" class="inline">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-800 p-1 rounded transition-colors" title="<?php echo __('លុបតារាង'); ?>"><i class="fas fa-trash"></i></button>
                                    </form>
                                
                                </div>
                                <!-- Mobile actions -->
                                <div class="md:hidden relative">
                                    <button class="mobile-actions-btn p-1 text-gray-600 hover:text-gray-800 transition-colors" data-id="<?= $t['id'] ?>"><i class="fa-solid fa-ellipsis-v"></i></button>
                                    <div class="mobile-actions-menu hidden absolute right-0 top-full bg-white border rounded shadow p-2 z-10 min-w-max" data-id="<?= $t['id'] ?>">
                                        
                                        <button class="table-edit-link text-blue-600 py-1 px-2 hover:bg-blue-50 rounded transition-colors w-full text-left" data-id="<?= $t['id'] ?>"><?php echo __('កែសម្រួល'); ?></button>
                                        <form method="post" action="?action=duplicate_table">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-purple-600 py-1 px-2 hover:bg-purple-50 rounded transition-colors w-full text-left"><i class="fas fa-copy mr-1"></i><?php echo __('ចម្លង'); ?></button>
                                        </form>
                                        
                                        <a href="?action=print_table_receipt&id=<?= $t['id'] ?>" target="_blank" class="text-green-600 py-1 px-2 hover:bg-green-50 rounded transition-colors block"><i class="fas fa-print mr-1"></i><?php echo __('ព្រីនបង្កាន់ដៃ'); ?></a>
                                        <?php if (!empty($t['booked_by']) || $t['is_running'] || $_SESSION['user']['role'] === 'pos'): ?>
                                        <form method="post" action="?action=stop_table" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-orange-600 py-1 px-2 hover:bg-orange-50 rounded transition-colors w-full text-left"><i class="fas fa-stop mr-1"></i><?php echo __('បញ្ចប់តារាង'); ?></button>
                                        </form>
                                        
                                        
                                        <?php endif; ?>
                                        <form method="post" action="?action=delete_table" onsubmit="return openDeleteModal(<?= $t['id'] ?>);">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-red-600 py-1 px-2 hover:bg-red-50 rounded transition-colors w-full text-left"><i class="fas fa-trash mr-1"></i><?php echo __('លុបតារាង'); ?></button>
                                        </form>
                                    
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Inactive Tables Section -->
            <?php if (!empty($inactiveTables)): ?>
            <div>
                <div class="my-6 flex items-center justify-center gap-4">
                    <div class="flex-1 h-px bg-gradient-to-r from-transparent via-gray-200 to-transparent"></div>
                    <div class="flex items-center gap-3 px-3">
                        <span class="inline-flex items-center justify-center bg-white border border-gray-200 text-gray-600 rounded-full p-2 shadow-sm">
                            <i class="fas fa-list-ul"></i>
                        </span>
                        <div class="text-center">
                            <div class="text-sm font-semibold text-gray-700"><?php echo __('តារាងអសកម្ម'); ?></div>
                            <div class="text-xs text-gray-400"><?php echo count($inactiveTables) . ' ' . __('តារាង'); ?></div>
                        </div>
                    </div>
                    <div class="flex-1 h-px bg-gradient-to-l from-transparent via-gray-200 to-transparent"></div>
                </div>
                <h3 class="text-md font-semibold mb-3 text-gray-600"><?php echo __('តារាងអសកម្ម'); ?></h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($inactiveTables as $t): ?>
                        <?php
                        // Determine table type dynamically
                        $tableType = 'small';
                        $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
                        $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
                        $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
                        
                        $smallList = array_map('intval', explode(',', $smallNumbers));
                        $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
                        $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
                        
                        $tableNumber = $t['table_number'] ?? 0;
                        $tableName = $t['name'] ?? '';
                        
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
                        $shiftType = $t['shift_type'] ?? '';
                        if (empty($shiftType)) {
                            $startHour = date('H', strtotime($t['start_time']));
                            if ($startHour >= 6 && $startHour < 16) {
                                $shiftType = 'morning';
                            } elseif ($startHour >= 16 && $startHour < 18) {
                                $shiftType = 'afternoon';
                            } else {
                                $shiftType = 'night';
                            }
                        }

                        // Get price per hour based on table type, day type, shift
                        $dayTypeStr = ($t['day_type'] === 'holiday') ? 'weekend' : $t['day_type'];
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
                                $basePrice = ($t['day_type'] === 'weekend') ? $weekendPrice : (($t['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                            }
                            
                            $shiftMultiplier = 1.0;
                            if ($shiftType === 'afternoon') {
                                $shiftMultiplier = 1.5;
                            } elseif ($shiftType === 'night') {
                                $shiftMultiplier = 2.0;
                            }
                            $pricePerHour = $basePrice * $shiftMultiplier;
                        }
                        
                        // Calculate total price accurately by considering shift changes over time
                        $totalPrice = 0;
                        $startTimestamp = !empty($t['start_time']) ? strtotime($t['start_time']) : false;
                        $currentTime = $startTimestamp ?: 0;
                        $endTime = $startTimestamp ? ($startTimestamp + (intval($t['minutes'] ?? 0) * 60)) : 0;
                        
                        // Calculate price for original booking period minute by minute
                        while ($currentTime < $endTime) {
                            $hour = date('H', $currentTime);
                            
                            // Determine shift type for this minute
                            $currentShiftType = 'morning';
                            if ($hour >= 6 && $hour < 16) {
                                $currentShiftType = 'morning';
                            } elseif ($hour >= 16 && $hour < 18) {
                                $currentShiftType = 'afternoon';
                            } else {
                                $currentShiftType = 'night';
                            }
                            
                            // Get price per hour for this shift
                            $currentPriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $currentShiftType;
                            $currentPricePerHour = $setting->getValue($currentPriceKey);
                            if (empty($currentPricePerHour)) {
                                // Fallback pricing
                                $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                $basePrice = $setting->getValue($basePriceKey);
                                if (empty($basePrice)) {
                                    $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                    $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                    $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                    $basePrice = ($t['day_type'] === 'weekend') ? $weekendPrice : (($t['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                                }
                                
                                $shiftMultiplier = 1.0;
                                if ($currentShiftType === 'afternoon') {
                                    $shiftMultiplier = 1.5;
                                } elseif ($currentShiftType === 'night') {
                                    $shiftMultiplier = 2.0;
                                }
                                $currentPricePerHour = $basePrice * $shiftMultiplier;
                            }
                            
                            // Apply currency conversion
                            if ($bookingCurrency === 'riel') {
                                $currentPricePerHour *= $exchangeRate;
                            }
                            
                            // Add price for this minute
                            $totalPrice += $currentPricePerHour / 60;
                            
                            // Move to next minute
                            $currentTime += 60;
                        }

                        // Get added times and calculate additional price
                        $tableTimes = $tableModel->getTableTimes($t['id']);
                        $additionalMinutes = 0;
                        $additionalPrice = 0;
                        foreach ($tableTimes as $time) {
                            $tstart = strtotime($time['start_time']);
                            $tend = strtotime($time['end_time']);
                            $durationMinutes = round(($tend - $tstart) / 60);
                            $durationHours = $durationMinutes / 60;
                            $additionalMinutes += $durationMinutes;
                            
                            // Calculate price for this added time period minute by minute
                            $timeCurrentTime = $tstart;
                            $timeEndTime = $tend;
                            $timePrice = 0;
                            
                            while ($timeCurrentTime < $timeEndTime) {
                                $timeHour = date('H', $timeCurrentTime);
                                
                                // Determine shift type for this minute
                                $timeShiftType = 'morning';
                                if ($timeHour >= 6 && $timeHour < 16) {
                                    $timeShiftType = 'morning';
                                } elseif ($timeHour >= 16 && $timeHour < 18) {
                                    $timeShiftType = 'afternoon';
                                } else {
                                    $timeShiftType = 'night';
                                }
                                
                                // Get price per hour for this shift
                                $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                                $timePricePerHour = $setting->getValue($timePriceKey);
                                if (empty($timePricePerHour)) {
                                    // Fallback pricing
                                    $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                    $basePrice = $setting->getValue($basePriceKey);
                                    if (empty($basePrice)) {
                                        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                        $basePrice = ($t['day_type'] === 'weekend') ? $weekendPrice : (($t['day_type'] === 'holiday') ? $holidayPrice : $normalPrice);
                                    }
                                    
                                    $shiftMultiplier = 1.0;
                                    if ($timeShiftType === 'afternoon') {
                                        $shiftMultiplier = 1.5;
                                    } elseif ($timeShiftType === 'night') {
                                        $shiftMultiplier = 2.0;
                                    }
                                    $timePricePerHour = $basePrice * $shiftMultiplier;
                                }
                                
                                // Apply currency conversion
                                if ($bookingCurrency === 'riel') {
                                    $timePricePerHour *= $exchangeRate;
                                }
                                
                                // Add price for this minute
                                $timePrice += $timePricePerHour / 60;
                                
                                // Move to next minute
                                $timeCurrentTime += 60;
                            }
                            
                            $additionalPrice += $timePrice;
                        }
                        
                        $totalMinutes = $t['minutes'] + $additionalMinutes;
                        $originalPrice = $totalPrice;
                        $addedPrice = $additionalPrice;
                        $totalPrice = $originalPrice + $addedPrice;
                        $totalPrice = max(0, $totalPrice - floatval($t['discount'] ?? 0));
                        $originalPrice = max(0, $originalPrice - floatval($t['discount'] ?? 0));
                        $originalMinutes = $t['minutes'];
                        $addedMinutes = $additionalMinutes;
                        ?>
                        <div class="bg-gradient-to-r from-gray-50 to-gray-100 border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow duration-200 table-item" data-id="<?= $t['id'] ?>" data-minutes="<?= intval($totalMinutes) ?>" data-start-time="<?= $t['start_time'] ?>" data-running="<?= $t['is_running'] ?>" data-status="<?= $t['status'] ?? 'available' ?>" data-table-number="<?= $tableNumber ?>" data-name="<?= htmlspecialchars($t['name']) ?>" data-sport-type="<?= htmlspecialchars($t['sport_type']) ?>" data-day-type="<?= htmlspecialchars($t['day_type']) ?>" data-shift-type="<?= htmlspecialchars($shiftType) ?>" data-table-type="<?= $tableType ?>" data-discount="<?= floatval($t['discount'] ?? 0) ?>">
                            <div class="mb-3">
                                <div class="font-semibold text-gray-800 text-lg flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-table-tennis mr-2 text-gray-500"></i>
                                        <?= htmlspecialchars($t['name']) ?> 
                                        <?php if (!empty($t['start_time']) && strtotime($t['start_time']) > 0): ?>
                                            <span class="inline-block bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded-full font-medium ml-2"><?php echo date('h:i A', strtotime($t['start_time'])); ?> - <?php echo date('h:i A', strtotime($t['start_time']) + $totalMinutes * 60); ?></span>
                                        <?php else: ?>
                                            <span class="inline-block bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded-full font-medium ml-2"><?php echo formatHours($totalMinutes / 60); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        
                                        <!-- Add time button -->
                                        <button class="add-time-btn text-green-600 hover:text-green-800 p-1 rounded transition-colors" data-id="<?= $t['id'] ?>" title="Add Time"><i class="fas fa-plus"></i></button>
                                        
                                        <?php if (!empty($t['booked_by']) || $t['is_running']): ?>
                                        <form method="post" action="?action=stop_table" class="inline" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-orange-600 hover:text-orange-800 p-1 rounded transition-colors" title="<?php echo __('បញ្ចប់តារាង'); ?>"><i class="fas fa-stop"></i> <?php echo __('បញ្ចប់'); ?></button>
                                        </form>
                                        <?php endif; ?>
                                    
                                    </div>
                                </div>
                                <div class="text-sm text-gray-600 mt-1"><?php echo __('ម៉ោង៖'); ?> <span class="text-green-600"><?php echo formatHours($originalMinutes / 60); ?></span> + <span class="text-blue-600"><?php echo formatHours($addedMinutes / 60); ?></span> = <span class="font-semibold"><?php echo formatHours($totalMinutes / 60); ?></span> | <?php echo __('ថ្ងៃ៖'); ?> <?= htmlspecialchars(ucfirst($t['day_type'])) ?></div>
                                <div class="text-sm text-green-700 font-medium mt-1"><?php echo __('តម្លៃសរុប៖'); ?> <span class="text-green-600"><?php echo $currencySymbol . number_format($originalPrice, 2); ?></span> + <span class="text-blue-600"><?php echo $currencySymbol . number_format($addedPrice, 2); ?></span> = <span class="font-bold"><?php echo $currencySymbol . number_format($totalPrice, 2); ?></span></div>
                                <?php if (($t['status'] ?? 'available') === 'booked'): ?>
                                    <div class="text-sm text-purple-700 mt-1"><?php echo __('បានកក់៖'); ?> <?= htmlspecialchars($t['booked_by'] ?? '') ?></div>
                                <?php endif; ?>
                            
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <!-- Start Booked button removed -->
                                </div>
                                <!-- Desktop actions -->
                                <div class="hidden md:flex items-center gap-2">
                                    
                                    <button class="table-edit-link text-blue-600 hover:text-blue-800 p-1 rounded transition-colors" data-id="<?= $t['id'] ?>" title="<?php echo __('កែសម្រួល'); ?>" type="button"><i class="fas fa-edit"></i></button>
                                    <form method="post" action="?action=duplicate_table" class="inline">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-purple-600 hover:text-purple-800 p-1 rounded transition-colors" title="<?php echo __('ចម្លងតារាង'); ?>"><i class="fas fa-copy"></i></button>
                                    </form>
                                    
                                    <a href="?action=print_table_receipt&id=<?= $t['id'] ?>" target="_blank" class="text-green-600 hover:text-green-800 p-1 rounded transition-colors" title="<?php echo __('ព្រីនបង្កាន់ដៃ'); ?>"><i class="fas fa-print"></i></a>
                                    <?php if (!empty($t['booked_by']) || $t['is_running'] || $_SESSION['user']['role'] === 'pos'): ?>
                                    <form method="post" action="?action=stop_table" class="inline" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-orange-600 hover:text-orange-800 p-1 rounded transition-colors" title="<?php echo __('Stop Table'); ?>"><i class="fas fa-stop"></i></button>
                                    </form>
                                    
                                    
                                    <form method="post" action="?action=delete_table" onsubmit="return openDeleteModal(<?= $t['id'] ?>);">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-800 p-1 rounded transition-colors" title="<?php echo __('លុប'); ?>"><i class="fas fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                
                                </div>
                                <!-- Mobile actions -->
                                <div class="md:hidden relative">
                                    <button class="mobile-actions-btn p-1 text-gray-600 hover:text-gray-800 transition-colors" data-id="<?= $t['id'] ?>"><i class="fa-solid fa-ellipsis-v"></i></button>
                                    <div class="mobile-actions-menu hidden absolute right-0 top-full bg-white border rounded shadow p-2 z-10 min-w-max" data-id="<?= $t['id'] ?>">
                                        
                                        <button class="table-edit-link text-blue-600 py-1 px-2 hover:bg-blue-50 rounded transition-colors w-full text-left" data-id="<?= $t['id'] ?>"><?php echo __('កែសម្រួល'); ?></button>
                                        <form method="post" action="?action=duplicate_table">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-purple-600 py-1 px-2 hover:bg-purple-50 rounded transition-colors w-full text-left"><i class="fas fa-copy mr-1"></i><?php echo __('ចម្លង'); ?></button>
                                        </form>
                                        
                                        <a href="?action=print_table_receipt&id=<?= $t['id'] ?>" target="_blank" class="text-green-600 py-1 px-2 hover:bg-green-50 rounded transition-colors block"><i class="fas fa-print mr-1"></i><?php echo __('ព្រីនបង្កាន់ដៃ'); ?></a>
                                        <?php if (!empty($t['booked_by']) || $t['is_running'] || $_SESSION['user']['role'] === 'pos'): ?>
                                        <form method="post" action="?action=stop_table" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-orange-600 py-1 px-2 hover:bg-orange-50 rounded transition-colors w-full text-left"><i class="fas fa-stop mr-1"></i><?php echo __('បញ្ចប់តារាង'); ?></button>
                                        </form>
                                        
                                        
                                        <form method="post" action="?action=delete_table" onsubmit="return openDeleteModal(<?= $t['id'] ?>);">
                                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                            <button type="submit" class="text-red-600 py-1 px-2 hover:bg-red-50 rounded transition-colors w-full text-left"><?php echo __('លុប'); ?></button>
                                        </form>
                                        <?php endif; ?>
                                    
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

    </div>

<?php endif; ?>

<?php if (isset($_SESSION['schedule_session']) && !isset($_SESSION['schedule_session']['closed_at'])): ?>
<div class="bg-gray-50 p-6 rounded-lg shadow mt-6">
    <h2 class="text-lg font-semibold mb-4"><?php echo __('រូបភាពតារាង'); ?></h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 justify-center">
        <?php for ($i = 1; $i <= $maxTable; $i++): ?>
        <?php $canClick = isset($_SESSION['schedule_session']) && !isset($unavailableTables[$i]); ?>
        <?php $safeName = addslashes(htmlspecialchars($tableNames[$i] ?? 'Table ' . $i)); ?>
        <?php $imgSrc = htmlspecialchars($tableImages[$i] ?? $defaultTableImage); ?>
        <div class="relative">
            <?php if ($canClick): ?>
            <button
                type="button"
                onclick="openAddTableModal(<?php echo $i; ?>, '<?php echo $safeName; ?>')"
                class="group w-full block overflow-hidden rounded-xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-200 bg-white focus:outline-none focus:ring-4 focus:ring-indigo-300"
                aria-label="<?php echo htmlspecialchars($tableNames[$i] ?? 'Table ' . $i); ?>"
                title="<?php echo htmlspecialchars($tableNames[$i] ?? 'Table ' . $i); ?>"
            >
                <div class="relative">
                    <img src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($tableNames[$i] ?? 'Table ' . $i); ?>" class="w-full h-28 md:h-36 object-cover transition-transform duration-300 group-hover:scale-105" />
                    <!-- Always-visible subtle overlay to improve contrast for text -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>

                    <div class="absolute left-3 bottom-3 text-left">
                        <div class="text-white text-lg md:text-xl font-semibold leading-tight drop-shadow-md"><?php echo htmlspecialchars($tableNames[$i] ?? 'Table ' . $i); ?></div>
                        <div class="text-gray-200 text-sm md:text-sm mt-0.5">តារាងលេខ <?php echo $i; ?></div>
                    </div>

                    <div class="absolute top-3 right-3">
                        <span class="inline-flex items-center justify-center bg-white bg-opacity-95 text-indigo-800 text-sm md:text-sm font-semibold px-2 py-1 rounded-full shadow-sm">#<?php echo $i; ?></span>
                    </div>
                </div>
                <!-- Footer area for additional readable info -->
                <div class="px-3 py-2 bg-white/80 backdrop-blur-sm">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700 font-medium"><?php echo __('មិនទាន់បានកក់'); ?></div>
                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($tableNames[$i] ?? 'Table ' . $i); ?></div>
                    </div>
                </div>
            </button>
            <?php else: ?>
            <div class="w-full block overflow-hidden rounded-xl shadow-sm transform opacity-90 pointer-events-none bg-gray-50">
                <div class="relative">
                    <img src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($tableNames[$i] ?? 'Table ' . $i); ?>" class="w-full h-28 md:h-36 object-cover filter grayscale brightness-75" />
                    <!-- Red overlay for disabled/unavailable -->
                    <div class="absolute inset-0 bg-red-600/60 flex items-center justify-center">
                        <div class="text-center px-3">
                            <div class="text-white text-lg md:text-xl font-semibold leading-tight">បានកក់តារាង</div>
                            <div class="text-red-100 text-sm mt-1"><?php echo __('មិនអាចចុចបានទេ'); ?></div>
                        </div>
                    </div>
                    <div class="absolute top-3 right-3">
                        <span class="inline-flex items-center justify-center bg-red-100 bg-opacity-95 text-red-800 text-sm font-semibold px-2 py-1 rounded-full shadow-sm">#<?php echo $i; ?></span>
                    </div>
                </div>
                <div class="px-3 py-2 bg-red-50">
                    <div class="text-sm text-red-700"><?php echo __('មិនអាចចុចបានទេ'); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<!-- Modal for adding table -->
<div id="add-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 max-h-[90vh] overflow-hidden transform transition-all duration-300 scale-100 flex flex-col">
        <!-- Header with gradient -->
        <div class="bg-gradient-to-r from-green-600 via-emerald-600 to-teal-600 p-4 text-white relative flex-shrink-0">
            <div class="absolute top-0 left-0 w-full h-full bg-black bg-opacity-10"></div>
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="bg-white bg-opacity-20 p-2 rounded-full">
                            <i class="fas fa-plus text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold"><?php echo __('បន្ថែមតារាង'); ?></h2>
                            <p class="text-green-100 text-sm"><?php echo __('បង្កើតការកក់តារាងថ្មី'); ?></p>
                        </div>
                    </div>
                    <button onclick="closeAddTableModal()" class="text-white hover:text-green-200 transition-colors duration-200 text-xl leading-none p-2 hover:bg-white hover:bg-opacity-10 rounded-full">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Form Content -->
        <div class="p-6 overflow-y-auto flex-1">
            <form action="?action=add_table" method="post" class="space-y-4">
                <input type="hidden" name="sport_type" id="add_sport_type" value="<?php echo htmlspecialchars($_SESSION['schedule_session']['sport_type'] ?? 'football'); ?>">
                <input type="hidden" name="day_type" id="add_day_type" value="<?php echo htmlspecialchars($_SESSION['schedule_session']['day_type'] ?? 'normal'); ?>">
                <input type="hidden" name="table_number" id="table_number" value="">

                <!-- Shift Type -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-sun text-orange-500 mr-2"></i>
                        <?php echo __('វេន'); ?>
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift_type" value="morning" class="sr-only peer" required>
                            <div class="p-2 border-2 border-gray-200 rounded-lg peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all duration-200 text-center hover:border-orange-300">
                                <div class="text-lg mb-1"><img src="https://cdn-icons-png.flaticon.com/512/11175/11175434.png" alt="Morning" class="w-6 h-6 mx-auto"></div>
                                <div class="text-xs font-medium text-gray-700">ព្រឹក</div>
                                <div class="text-xs text-gray-500">6:00-16:00</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift_type" value="afternoon" class="sr-only peer">
                            <div class="p-2 border-2 border-gray-200 rounded-lg peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all duration-200 text-center hover:border-orange-300">
                                <div class="text-lg mb-1"><img src="https://cdn-icons-png.flaticon.com/512/10129/10129243.png" alt="Afternoon" class="w-6 h-6 mx-auto"></div>
                                <div class="text-xs font-medium text-gray-700">រសៀល</div>
                                <div class="text-xs text-gray-500">16:00-18:00</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift_type" value="night" class="sr-only peer">
                            <div class="p-2 border-2 border-gray-200 rounded-lg peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all duration-200 text-center hover:border-orange-300">
                                <div class="text-lg mb-1"><img src="https://cdn-icons-png.flaticon.com/512/7549/7549325.png" alt="Night" class="w-6 h-6 mx-auto"></div>
                                <div class="text-xs font-medium text-gray-700">យប់</div>
                                <div class="text-xs text-gray-500">18:00+</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Name -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-tag text-purple-500 mr-2"></i>
                        <?php echo __('ឈ្មោះ'); ?>
                    </label>
                    <input type="text" name="name" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                </div>

                <!-- Start Time -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-clock text-indigo-500 mr-2"></i>
                        <?php echo __('ពេលចាប់ផ្តើម'); ?>
                    </label>
                    <input type="time" name="start_time" id="add_start_time" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                    <div class="flex flex-wrap gap-1 mt-2">
                        <?php for ($h = 0; $h < 24; $h++): ?>
                            <button type="button" class="hour-btn px-2 py-1 text-xs bg-indigo-100 hover:bg-indigo-200 text-indigo-800 rounded" data-target="add_start_time" data-hour="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?></button>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- End Time -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-clock text-red-500 mr-2"></i>
                        <?php echo __('ពេលបញ្ចប់'); ?>
                    </label>
                    <input type="time" name="end_time" id="add_end_time" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                    <div class="flex flex-wrap gap-1 mt-2">
                        <?php for ($h = 0; $h < 24; $h++): ?>
                            <button type="button" class="hour-btn px-2 py-1 text-xs bg-red-100 hover:bg-red-200 text-red-800 rounded" data-target="add_end_time" data-hour="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?></button>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Price Display -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-dollar-sign text-green-500 mr-2"></i>
                        <?php echo __('តម្លៃសរុប'); ?>
                    </label>
                    <div id="add_price_display" class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg bg-gray-100 text-center font-semibold text-lg">0.00</div>
                </div>

                <!-- Discount -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-percent text-red-500 mr-2"></i>
                        <?php echo __('បញ្ចុះតម្លៃ'); ?> (<?php echo $currencySymbol; ?>)
                    </label>
                    <input type="number" name="discount" id="add_discount" step="0.01" min="0" class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeAddTableModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-4 rounded-lg transition-all duration-200 border border-gray-300 hover:border-gray-400">
                        <i class="fas fa-times mr-2"></i>
                        <?php echo __('បោះបង់'); ?>
                    </button>
                    <button type="submit" class="flex-1 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white font-bold py-2 px-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                        <i class="fas fa-plus mr-2"></i>
                        <?php echo __('បន្ថែមតារាង'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Table Modal -->
<div id="edit-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 max-h-[90vh] overflow-hidden transform transition-all duration-300 scale-100 flex flex-col">
        <!-- Header with gradient -->
        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-600 p-4 text-white relative flex-shrink-0">
            <div class="absolute top-0 left-0 w-full h-full bg-black bg-opacity-10"></div>
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="bg-white bg-opacity-20 p-2 rounded-full">
                            <i class="fas fa-edit text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold"><?php echo __('កែសម្រួលតារាង'); ?></h2>
                            <p class="text-blue-100 text-sm"><?php echo __('កែសម្រួលព័ត៌មានតារាង'); ?></p>
                        </div>
                    </div>
                    <button onclick="closeEditTableModal()" class="text-white hover:text-blue-200 transition-colors duration-200 text-xl leading-none p-2 hover:bg-white hover:bg-opacity-10 rounded-full">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Form Content -->
        <div class="p-6 overflow-y-auto flex-1">
            <form id="edit-table-form" action="?action=edit_table" method="post" class="space-y-4">
                <input type="hidden" name="id" id="edit_table_id">
                
                <!-- Table Number -->
                <div class="space-y-1" style="display: none;">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-hashtag text-blue-500 mr-2"></i>
                        <?php echo __('លេខតារាង'); ?>
                    </label>
                    <input type="number" name="table_number" id="edit_table_number" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-all duration-200 bg-gray-50 hover:bg-white" min="1">
                </div>
                
                <!-- Sport Type -->
                <div class="space-y-1" style="display: none;">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-futbol text-green-500 mr-2"></i>
                        <?php echo __('ប្រភេទកីឡា'); ?>
                    </label>
                    <div class="relative">
                        <select name="sport_type" id="edit_sport_type" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-green-500 focus:ring-2 focus:ring-green-200 transition-all duration-200 bg-gray-50 hover:bg-white appearance-none pr-8">
                            <option value="football"><?php echo __('⚽ Football'); ?></option>
                            <option value="volleyball"><?php echo __('🏐 Volleyball'); ?></option>
                        </select>
                        <div class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Name -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-tag text-purple-500 mr-2"></i>
                        ឈ្មោះ
                    </label>
                    <input type="text" name="name" id="edit_name" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                </div>
                
                <!-- Start Time -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-clock text-indigo-500 mr-2"></i>
                        <?php echo __('ពេលចាប់ផ្តើម'); ?>
                    </label>
                    <input type="time" name="start_time" id="edit_start_time" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                    <div class="flex flex-wrap gap-1 mt-2">
                        <?php for ($h = 0; $h < 24; $h++): ?>
                            <button type="button" class="hour-btn px-2 py-1 text-xs bg-indigo-100 hover:bg-indigo-200 text-indigo-800 rounded" data-target="edit_start_time" data-hour="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?></button>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <!-- End Time -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-clock text-red-500 mr-2"></i>
                        <?php echo __('ពេលបញ្ចប់'); ?>
                    </label>
                    <input type="time" name="end_time" id="edit_end_time" class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:ring-2 focus:ring-red-200 transition-all duration-200 bg-gray-50 hover:bg-white">
                    <div class="flex flex-wrap gap-1 mt-2">
                        <?php for ($h = 0; $h < 24; $h++): ?>
                            <button type="button" class="hour-btn px-2 py-1 text-xs bg-red-100 hover:bg-red-200 text-red-800 rounded" data-target="edit_end_time" data-hour="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?></button>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <!-- Day Type -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-calendar-day text-teal-500 mr-2"></i>
                        <?php echo __('ប្រភេទថ្ងៃ'); ?>
                    </label>
                    <div class="relative">
                        <select name="day_type" id="edit_day_type" required class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all duration-200 bg-gray-50 hover:bg-white appearance-none pr-8">
                            <option value="normal"><?php echo __('📅 ធម្មតា'); ?></option>
                            <option value="weekend"><?php echo __('🏖️ ចុងសប្តាហ៍'); ?></option>
                            <option value="holiday"><?php echo __('🎉 ថ្ងៃឈប់សម្រាក'); ?></option>
                        </select>
                        <div class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Shift Type -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-sun text-orange-500 mr-2"></i>
                        ប្រភេទវេន
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift_type" value="morning" id="edit_shift_morning" class="sr-only peer">
                            <div class="p-2 border-2 border-gray-200 rounded-lg peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all duration-200 text-center hover:border-orange-300">
                                <div class="text-lg mb-1"><img src="https://cdn-icons-png.flaticon.com/512/11175/11175434.png" alt="Morning" class="w-6 h-6 mx-auto"></div>
                                <div class="text-xs font-medium text-gray-700">ព្រឹក</div>
                                <div class="text-xs text-gray-500">6:00-16:00</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift_type" value="afternoon" id="edit_shift_afternoon" class="sr-only peer">
                            <div class="p-2 border-2 border-gray-200 rounded-lg peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all duration-200 text-center hover:border-orange-300">
                                <div class="text-lg mb-1"><img src="https://cdn-icons-png.flaticon.com/512/10129/10129243.png" alt="Afternoon" class="w-6 h-6 mx-auto"></div>
                                <div class="text-xs font-medium text-gray-700">រសៀល</div>
                                <div class="text-xs text-gray-500">16:00-18:00</div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="shift_type" value="night" id="edit_shift_night" class="sr-only peer">
                            <div class="p-2 border-2 border-gray-200 rounded-lg peer-checked:border-orange-500 peer-checked:bg-orange-50 transition-all duration-200 text-center hover:border-orange-300">
                                <div class="text-lg mb-1"><img src="https://cdn-icons-png.flaticon.com/512/7549/7549325.png" alt="Night" class="w-6 h-6 mx-auto"></div>
                                <div class="text-xs font-medium text-gray-700">យប់</div>
                                <div class="text-xs text-gray-500">18:00+</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <!-- Discount -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-percent text-yellow-500 mr-2"></i>
                        <?php echo __('បញ្ចុះតម្លៃ'); ?>
                    </label>
                    <input type="number" name="discount" id="edit_discount" step="0.01" min="0" class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:border-yellow-500 focus:ring-2 focus:ring-yellow-200 transition-all duration-200 bg-gray-50 hover:bg-white" placeholder="0.00">
                </div>
                
                <!-- Price Display -->
                <div class="space-y-1">
                    <label class="block text-sm font-semibold text-gray-700 flex items-center">
                        <i class="fas fa-dollar-sign text-green-500 mr-2"></i>
                        <?php echo __('តម្លៃ'); ?>
                    </label>
                    <div id="edit_price_display" class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg bg-gray-100 text-center font-semibold text-lg">0.00</div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeEditTableModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-4 rounded-lg transition-all duration-200 border border-gray-300 hover:border-gray-400">
                        <i class="fas fa-times mr-2"></i>
                        <?php echo __('បោះបង់'); ?>
                    </button>
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-2 px-4 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                        <i class="fas fa-save mr-2"></i>
                        <?php echo __('រក្សាការផ្លាស់ប្តូរ'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal for adding time -->
<div id="add-time-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold"><?php echo __('បន្ថែមពេលវេលា'); ?></h2>
            <button onclick="closeAddTimeModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <form action="?action=add_table_time" method="post">
            <input type="hidden" name="table_id" id="time_table_id" value="">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('ពេលចាប់ផ្តើម'); ?></label>
                <input type="time" name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('ពេលបញ្ចប់'); ?></label>
                <input type="time" name="end_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('វេន'); ?></label>
                <select name="shift_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">ជ្រើសរើសវេន</option>
                    <?php foreach ($activeShifts as $shift): ?>
                        <option value="<?php echo $shift['id']; ?>"><?php echo htmlspecialchars($shift['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeAddTimeModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded"><?php echo __('បោះបង់'); ?></button>
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded"><?php echo __('បន្ថែមពេលវេលា'); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for stopping table -->
<div id="stop-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold"><?php echo __('បញ្ចប់តារាង'); ?></h2>
            <button onclick="closeStopModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <p class="mb-4"><?php echo __('តើអ្នកពិតជាចង់បញ្ចប់តារាងនេះទេ?'); ?></p>
        <form id="stop-table-form" action="?action=stop_table" method="post">
            <input type="hidden" name="id" id="stop_table_id" value="">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeStopModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded"><?php echo __('បោះបង់'); ?></button>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded"><?php echo __('បញ្ចប់តារាង'); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for deleting table -->
<div id="delete-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold"><?php echo __('លុបតារាង'); ?></h2>
            <button onclick="closeDeleteModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <p class="mb-4"><?php echo __('តើអ្នកពិតជាចង់លុបតារាងនេះទេ?'); ?></p>
        <form id="delete-table-form" action="?action=delete_table" method="post">
            <input type="hidden" name="id" id="delete_table_id" value="">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded"><?php echo __('បោះបង់'); ?></button>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded"><?php echo __('លុបតារាង'); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for closing session -->
<div id="close-session-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold"><?php echo __('បិទវេន'); ?></h2>
            <button onclick="closeCloseSessionModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <p class="mb-4"><?php echo __('បិទវេននេះទេ?'); ?></p>
        <form id="close-session-form" action="?action=close_schedule_session" method="post">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeCloseSessionModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded"><?php echo __('បោះបង់'); ?></button>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded"><?php echo __('បិទវេន'); ?></button>
            </div>
        </form>
    </div>
</div>

<?php if (!isset($_SESSION['schedule_session']) || isset($_SESSION['schedule_session']['closed_at'])): ?>
<!-- Modal for opening session -->
<div id="open-session-modal" class="fixed inset-0 bg-gradient-to-br from-blue-900 via-purple-900 to-indigo-900 bg-opacity-95 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full mx-4 overflow-hidden transform transition-all duration-300 scale-100">
        <!-- Header with gradient -->
        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-indigo-600 p-6 text-white relative">
            <div class="absolute top-0 left-0 w-full h-full bg-black bg-opacity-10"></div>
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="bg-white bg-opacity-20 p-3 rounded-full">
                            <i class="fas fa-calendar-alt text-2xl"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold"><?php echo __('បើកវេន'); ?></h2>
                            <p class="text-blue-100 text-sm"><?php echo __('ចាប់ផ្តើមគ្រប់គ្រងតារាងកីឡា'); ?></p>
                        </div>
                    </div>
                    <a href="?action=dashboard" class="text-white hover:text-blue-200 transition-colors duration-200 text-2xl leading-none p-2 hover:bg-white hover:bg-opacity-10 rounded-full">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Form Content -->
        <div class="p-8">
            <form id="open-session-form" action="?action=open_schedule_session" method="post" class="space-y-6">
                <!-- Sport Selection -->
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-futbol text-blue-500 mr-2"></i>
                        <?php echo __('ជ្រើសរើសកីឡា'); ?>
                    </label>
                    <div class="relative">
                        <select name="sport_type" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-all duration-200 bg-gray-50 hover:bg-white appearance-none pr-10">
                            <option value="football" class="py-2"><?php echo __('⚽ Football'); ?></option>
                            <option value="volleyball" class="py-2"><?php echo __('🏐 Volleyball'); ?></option>
                        </select>
                        <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="shift_id" value="0">
                <div class="space-y-2" style="display: none;">
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clock text-purple-500 mr-2"></i>
                        <?php echo __('ជ្រើសរើសវេន'); ?>
                    </label>
                    <div class="relative">
                        <select name="shift_id" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition-all duration-200 bg-gray-50 hover:bg-white appearance-none pr-10" required>
                            <?php $first = true; ?>
                            <?php foreach ($activeShifts as $shift): ?>
                                <option value="<?php echo $shift['id']; ?>" class="py-2" <?php if ($first) { echo 'selected'; $first = false; } ?>>
                                    <?php
                                    $shiftIcon = '';
                                    $startHour = intval(explode(':', $shift['start_time'])[0]);
                                    if ($startHour >= 6 && $startHour < 12) {
                                        $shiftIcon = '<i class="fas fa-sun text-orange-500 text-lg mr-2"></i>';
                                    } elseif ($startHour >= 12 && $startHour < 17) {
                                        $shiftIcon = '<i class="fas fa-sun text-yellow-500 text-lg mr-2"></i>';
                                    } else {
                                        $shiftIcon = '<i class="fas fa-moon text-blue-500 text-lg mr-2"></i>';
                                    }
                                    echo $shiftIcon . ' ' . htmlspecialchars($shift['name'] . ' (' . $shift['start_time'] . ' - ' . $shift['end_time'] . ')');
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>
                </div>

                <!-- Day Type Selection -->
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-calendar-day text-green-500 mr-2"></i>
                        <?php echo __('ប្រភេទថ្ងៃ'); ?>
                    </label>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="day_type" value="normal" class="sr-only peer" checked>
                            <div class="p-3 border-2 border-gray-200 rounded-xl peer-checked:border-green-500 peer-checked:bg-green-50 transition-all duration-200 text-center hover:border-green-300">
                                <i class="fas fa-calendar-day text-green-500 text-2xl mb-1"></i>
                                <div class="text-sm font-medium text-gray-700"><?php echo __('ធម្មតា'); ?></div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="day_type" value="weekend" class="sr-only peer">
                            <div class="p-3 border-2 border-gray-200 rounded-xl peer-checked:border-blue-500 peer-checked:bg-blue-50 transition-all duration-200 text-center hover:border-blue-300">
                                <i class="fas fa-umbrella-beach text-blue-500 text-2xl mb-1"></i>
                                <div class="text-sm font-medium text-gray-700"><?php echo __('ចុងសប្តាហ៍'); ?></div>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="day_type" value="holiday" class="sr-only peer">
                            <div class="p-3 border-2 border-gray-200 rounded-xl peer-checked:border-purple-500 peer-checked:bg-purple-50 transition-all duration-200 text-center hover:border-purple-300">
                                <i class="fas fa-birthday-cake text-purple-500 text-2xl mb-1"></i>
                                <div class="text-sm font-medium text-gray-700"><?php echo __('ថ្ងៃឈប់សម្រាក'); ?></div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Opener Info -->
                <div class="bg-gradient-to-r from-gray-50 to-blue-50 p-4 rounded-xl border border-gray-200">
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-user text-indigo-500 mr-2"></i>
                        <?php echo __('អ្នកបើកវេន'); ?>
                    </label>
                    <div class="flex items-center space-x-3">
                        <div class="bg-indigo-100 p-2 rounded-full">
                            <i class="fas fa-user-circle text-indigo-600 text-lg"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?></div>
                            <div class="text-sm text-gray-500"><?php echo __('អ្នកប្រើប្រាស់បច្ចុប្បន្ន'); ?></div>
                        </div>
                    </div>
                    <input type="hidden" name="opener" value="<?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?>">
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <a href="?action=dashboard" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-3 px-6 rounded-xl transition-all duration-200 text-center border border-gray-300 hover:border-gray-400">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <?php echo __('ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង'); ?>
                    </a>
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-3 px-6 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                        <i class="fas fa-play mr-2"></i>
                        <?php echo __('បើកវេន'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Footer -->
        <div class="bg-gray-50 px-8 py-4 border-t border-gray-200">
            <div class="flex items-center justify-center text-sm text-gray-500">
                <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                <?php echo __('ការបើកវេននឹងអនុញ្ញាតឱ្យអ្នកគ្រប់គ្រងតារាងកីឡាសម្រាប់វេននេះ'); ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!isset($_SESSION['schedule_session']) || isset($_SESSION['schedule_session']['closed_at'])): ?>
<style>
/* Custom styles for the open session modal */
#open-session-modal select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.5em 1.5em;
    padding-right: 2.5rem;
}

#open-session-modal select:focus {
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

#open-session-modal input[type="radio"]:checked + div {
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.5);
}

/* Animation for radio buttons */
#open-session-modal input[type="radio"] + div {
    transition: all 0.2s ease-in-out;
}

#open-session-modal input[type="radio"] + div:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

/* Gradient text effect for header */
.modal-header-gradient {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Button hover effects */
#open-session-modal button:hover {
    transform: translateY(-1px);
}

#open-session-modal button:active {
    transform: translateY(0);
}

/* Form focus states */
#open-session-modal input:focus,
#open-session-modal select:focus {
    transform: scale(1.01);
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add focus to first select when modal is opened
    // Removed auto show
});

function openSessionModal() {
    const modal = document.getElementById('open-session-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.opacity = '0';
    modal.querySelector('.transform').style.transform = 'scale(0.9)';

    // Animate in
    setTimeout(() => {
        modal.style.transition = 'opacity 0.3s ease-out';
        modal.style.opacity = '1';
        modal.querySelector('.transform').style.transition = 'transform 0.3s ease-out';
        modal.querySelector('.transform').style.transform = 'scale(1)';
    }, 100);

    // Add focus to first select
    const firstSelect = modal.querySelector('select[name="sport_type"]');
    if (firstSelect) {
        setTimeout(() => firstSelect.focus(), 500);
    }
}
</script>

<?php endif; ?>

<?php if (isset($_SESSION['schedule_session'])): ?>
<style>
/* Responsive modal improvements for small screens */
@media (max-height: 600px) {
    #add-table-modal .transform,
    #edit-table-modal .transform {
        max-height: 95vh;
        margin-top: 10px;
        margin-bottom: 10px;
    }
    
    #add-table-modal .p-6,
    #edit-table-modal .p-6 {
        padding: 1rem;
    }
    
    #add-table-modal .space-y-4 > * + *,
    #edit-table-modal .space-y-4 > * + * {
        margin-top: 0.75rem;
    }
}

@media (max-width: 480px) {
    #add-table-modal,
    #edit-table-modal {
        padding: 0.5rem;
    }
    
    #add-table-modal .transform,
    #edit-table-modal .transform {
        max-width: 100%;
        margin: 0;
    }
}

/* Ensure modal content is scrollable */
#add-table-modal .overflow-y-auto,
#edit-table-modal .overflow-y-auto {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e0 #f7fafc;
}

#add-table-modal .overflow-y-auto::-webkit-scrollbar,
#edit-table-modal .overflow-y-auto::-webkit-scrollbar {
    width: 6px;
}

#add-table-modal .overflow-y-auto::-webkit-scrollbar-track,
#edit-table-modal .overflow-y-auto::-webkit-scrollbar-track {
    background: #f7fafc;
    border-radius: 3px;
}

#add-table-modal .overflow-y-auto::-webkit-scrollbar-thumb,
#edit-table-modal .overflow-y-auto::-webkit-scrollbar-thumb {
    background: #cbd5e0;
    border-radius: 3px;
}

#add-table-modal .overflow-y-auto::-webkit-scrollbar-thumb:hover,
#edit-table-modal .overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #a0aec0;
}
</style>
<script>
const shifts = <?php echo str_replace('</script>', '<\/script>', json_encode($activeShifts)); ?>;
const TABLE_PRICES = <?php echo json_encode($pricesByType); ?>;
var currentEditTableType;
var currentEditMinutes;

function calculateAddPrice() {
    const startTime = document.getElementById('add_start_time').value;
    const endTime = document.getElementById('add_end_time').value;
    const shiftType = document.querySelector('input[name="shift_type"]:checked')?.value;
    const discount = parseFloat(document.getElementById('add_discount').value) || 0;
    
    if (!startTime || !shiftType) {
        document.getElementById('add_price_display').textContent = '0.00';
        return;
    }
    
    // If end time is empty, assume minimum 1 hour duration
    let calculatedEndTime = endTime;
    if (!endTime) {
        const start = new Date('1970-01-01T' + startTime);
        const end = new Date(start.getTime() + 60 * 60 * 1000); // Add 1 hour
        calculatedEndTime = end.toTimeString().slice(0, 5);
    }
    
    const start = new Date('1970-01-01T' + startTime);
    const end = new Date('1970-01-01T' + calculatedEndTime);
    if (end <= start) {
        document.getElementById('add_price_display').textContent = '0.00';
        return;
    }
    // Determine table type from number
    const tableNumber = parseInt(document.getElementById('table_number').value) || 1;
    let tableType = 'small';
    const smallNumbers = <?php echo json_encode(array_map('intval', explode(',', $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10'))); ?>;
    const bigBackNumbers = <?php echo json_encode(array_map('intval', explode(',', $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15'))); ?>;
    const bigFrontNumbers = <?php echo json_encode(array_map('intval', explode(',', $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20'))); ?>;
    if (bigBackNumbers.includes(tableNumber)) tableType = 'big_back';
    else if (bigFrontNumbers.includes(tableNumber)) tableType = 'big_front';
    // Get sport and day type
    const sportType = document.getElementById('add_sport_type').value;
    const dayType = document.getElementById('add_day_type').value;
    const dayTypeStr = (dayType === 'holiday') ? 'weekend' : dayType;
    // Calculate price minute by minute for accurate partial hour pricing
    let currentTime = new Date(start);
    const endTimeDate = new Date(end);
    let totalPrice = 0;
    
    while (currentTime < endTimeDate) {
        const hour = currentTime.getHours();
        const minute = currentTime.getMinutes();
        
        // Determine shift type based on hour
        let currentShiftType = 'morning';
        if (hour >= 6 && hour < 16) {
            currentShiftType = 'morning';
        } else if (hour >= 16 && hour < 18) {
            currentShiftType = 'afternoon';
        } else {
            currentShiftType = 'night';
        }
        
        // Get price per hour for this shift
        let pricePerHour = 0;
        if (TABLE_PRICES[tableType] && TABLE_PRICES[tableType][dayTypeStr] && TABLE_PRICES[tableType][dayTypeStr][currentShiftType]) {
            pricePerHour = TABLE_PRICES[tableType][dayTypeStr][currentShiftType];
        }
        
        // Calculate price per minute
        const pricePerMinute = pricePerHour / 60;
        
        // Add price for this minute
        totalPrice += pricePerMinute;
        
        // Move to next minute
        currentTime.setMinutes(currentTime.getMinutes() + 1);
    }
    // Apply currency
    const bookingCurrency = '<?php echo $setting->getValue('table_booking_currency') ?: 'usd'; ?>';
    const currencySymbol = bookingCurrency === 'riel' ? '៛' : '$';
    if (bookingCurrency === 'riel') {
        const exchangeRate = <?php echo $setting->getValue('exchange_rate') ?: 4000; ?>;
        totalPrice *= exchangeRate;
    }
    // Subtract discount
    totalPrice -= discount;
    if (totalPrice < 0) totalPrice = 0;
    document.getElementById('add_price_display').textContent = currencySymbol + totalPrice.toFixed(2);
}

function openAddTableModal(number, name) {
    const tableNumberInput = document.getElementById('table_number');
    if (tableNumberInput) {
        tableNumberInput.value = number;
    }
    const nameInput = document.querySelector('#add-table-modal input[name="name"]');
    if (nameInput) {
        nameInput.value = name;
    }
    calculateAddPrice();
    const modal = document.getElementById('add-table-modal');
    const modalContent = modal.querySelector('.transform');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.opacity = '0';
    modalContent.style.transform = 'translateY(-100%) scale(0.9)';
    setTimeout(() => {
        modal.style.transition = 'opacity 0.3s ease-out';
        modal.style.opacity = '1';
        modalContent.style.transition = 'transform 0.3s ease-out';
        modalContent.style.transform = 'translateY(0) scale(1)';
    }, 100);
    // Add event listeners for price calculation
    document.getElementById('add_start_time').addEventListener('change', calculateAddPrice);
    document.getElementById('add_end_time').addEventListener('change', calculateAddPrice);
    // Listen to shift type radio button changes
    document.querySelectorAll('input[name="shift_type"]').forEach(radio => {
        radio.addEventListener('change', calculateAddPrice);
    });
    // Listen to discount changes
    document.getElementById('add_discount').addEventListener('input', calculateAddPrice);
    
    // Scroll to top of modal content on small screens
    const formContent = modal.querySelector('.overflow-y-auto');
    if (formContent) {
        formContent.scrollTop = 0;
    }
}

function closeAddTableModal() {
    const modal = document.getElementById('add-table-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openAddTimeModal(tableId) {
    document.getElementById('time_table_id').value = tableId;
    const modal = document.getElementById('add-time-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeAddTimeModal() {
    const modal = document.getElementById('add-time-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openStopModal(tableId) {
    document.getElementById('stop_table_id').value = tableId;
    const modal = document.getElementById('stop-table-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    return false; // prevent form submit
}

function closeStopModal() {
    const modal = document.getElementById('stop-table-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openDeleteModal(tableId) {
    document.getElementById('delete_table_id').value = tableId;
    const modal = document.getElementById('delete-table-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    return false; // prevent form submit
}

function closeDeleteModal() {
    const modal = document.getElementById('delete-table-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openCloseSessionModal() {
    const modal = document.getElementById('close-session-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCloseSessionModal() {
    const modal = document.getElementById('close-session-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openEditTableModal(tableData) {
    document.getElementById('edit_table_id').value = tableData.id;
    document.getElementById('edit_table_number').value = tableData.tableNumber;
    document.getElementById('edit_sport_type').value = tableData.sportType;
    document.getElementById('edit_name').value = tableData.name;
    document.getElementById('edit_start_time').value = tableData.startTime;
    document.getElementById('edit_end_time').value = tableData.endTime;
    document.getElementById('edit_day_type').value = tableData.dayType;
    
    // Set shift type radio button
    const shiftRadios = document.querySelectorAll('input[name="shift_type"]');
    shiftRadios.forEach(radio => {
        if (radio.value === tableData.shiftType) {
            radio.checked = true;
        }
    });
    
    // Set discount value
    document.getElementById('edit_discount').value = tableData.discount || 0;
    
    currentEditTableType = tableData.tableType;
    currentEditMinutes = tableData.minutes;
    calculateEditPrice();
    const modal = document.getElementById('edit-table-modal');
    const modalContent = modal.querySelector('.transform');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.opacity = '0';
    modalContent.style.transform = 'translateY(-100%) scale(0.9)';
    setTimeout(() => {
        modal.style.transition = 'opacity 0.3s ease-out';
        modal.style.opacity = '1';
        modalContent.style.transition = 'transform 0.3s ease-out';
        modalContent.style.transform = 'translateY(0) scale(1)';
    }, 100);
    // Add event listener for start time change
    document.getElementById('edit_start_time').removeEventListener('change', updateEndTime);
    document.getElementById('edit_start_time').addEventListener('change', updateEndTime);
    // Add event listeners for price calculation
    document.getElementById('edit_sport_type').addEventListener('change', calculateEditPrice);
    document.getElementById('edit_day_type').addEventListener('change', calculateEditPrice);
    // Listen to shift type radio button changes
    document.querySelectorAll('input[name="shift_type"]').forEach(radio => {
        radio.addEventListener('change', calculateEditPrice);
    });
    document.getElementById('edit_end_time').addEventListener('change', calculateEditPrice);
    // Listen to discount changes
    document.getElementById('edit_discount').addEventListener('input', calculateEditPrice);
    
    // Scroll to top of modal content on small screens
    const formContent = modal.querySelector('.overflow-y-auto');
    if (formContent) {
        formContent.scrollTop = 0;
    }
}

function closeEditTableModal() {
    const modal = document.getElementById('edit-table-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function updateEndTime() {
    const startTime = document.getElementById('edit_start_time').value;
    const start = new Date('1970-01-01T' + startTime);
    const end = new Date(start.getTime() + parseInt(currentEditMinutes) * 60000);
    document.getElementById('edit_end_time').value = end.toTimeString().slice(0, 5);
    calculateEditPrice();
}

function calculateEditPrice() {
    const sportType = document.getElementById('edit_sport_type').value;
    const dayType = document.getElementById('edit_day_type').value;
    const shiftType = document.querySelector('input[name="shift_type"]:checked')?.value;
    const startTime = document.getElementById('edit_start_time').value;
    const endTime = document.getElementById('edit_end_time').value;
    const discount = parseFloat(document.getElementById('edit_discount').value) || 0;
    
    if (!sportType || !dayType || !shiftType || !startTime) {
        document.getElementById('edit_price_display').textContent = '0.00';
        return;
    }
    
    // If end time is empty, assume minimum 1 hour duration
    let calculatedEndTime = endTime;
    if (!endTime) {
        const start = new Date('1970-01-01T' + startTime);
        const end = new Date(start.getTime() + 60 * 60 * 1000); // Add 1 hour
        calculatedEndTime = end.toTimeString().slice(0, 5);
    }
    
    const start = new Date('1970-01-01T' + startTime);
    const end = new Date('1970-01-01T' + calculatedEndTime);
    if (end <= start) {
        document.getElementById('edit_price_display').textContent = '0.00';
        return;
    }
    // Determine table type from current edit table type
    const tableType = currentEditTableType || 'small';
    const dayTypeStr = (dayType === 'holiday') ? 'weekend' : dayType;
    // Calculate price minute by minute for accurate partial hour pricing
    let currentTime = new Date(start);
    const endTimeDate = new Date(end);
    let totalPrice = 0;
    
    while (currentTime < endTimeDate) {
        const hour = currentTime.getHours();
        const minute = currentTime.getMinutes();
        
        // Determine shift type based on hour
        let currentShiftType = 'morning';
        if (hour >= 6 && hour < 16) {
            currentShiftType = 'morning';
        } else if (hour >= 16 && hour < 18) {
            currentShiftType = 'afternoon';
        } else {
            currentShiftType = 'night';
        }
        
        // Get price per hour for this shift
        let pricePerHour = 0;
        if (TABLE_PRICES[tableType] && TABLE_PRICES[tableType][dayTypeStr] && TABLE_PRICES[tableType][dayTypeStr][currentShiftType]) {
            pricePerHour = TABLE_PRICES[tableType][dayTypeStr][currentShiftType];
        }
        
        // Calculate price per minute
        const pricePerMinute = pricePerHour / 60;
        
        // Add price for this minute
        totalPrice += pricePerMinute;
        
        // Move to next minute
        currentTime.setMinutes(currentTime.getMinutes() + 1);
    }
    // Apply currency
    const bookingCurrency = '<?php echo $setting->getValue('table_booking_currency') ?: 'usd'; ?>';
    const currencySymbol = bookingCurrency === 'riel' ? '៛' : '$';
    if (bookingCurrency === 'riel') {
        const exchangeRate = <?php echo $setting->getValue('exchange_rate') ?: 4000; ?>;
        totalPrice *= exchangeRate;
    }
    // Subtract discount
    totalPrice -= discount;
    if (totalPrice < 0) totalPrice = 0;
    document.getElementById('edit_price_display').textContent = currencySymbol + totalPrice.toFixed(2);
}
</script>
<?php endif; ?>

<?php if (isset($_SESSION['schedule_session'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var openedAt = <?php echo $sessionOpenedAt; ?> * 1000; // to milliseconds
    setInterval(function() {
        var now = new Date().getTime();
        var elapsed = now - openedAt;
        var hours = Math.floor(elapsed / (1000 * 60 * 60));
        var minutes = Math.floor((elapsed % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((elapsed % (1000 * 60)) / 1000);
        var timerEl = document.getElementById('session-timer');
        if (timerEl) {
            timerEl.textContent = 
                (hours < 10 ? '0' : '') + hours + ':' +
                (minutes < 10 ? '0' : '') + minutes + ':' +
                (seconds < 10 ? '0' : '') + seconds;
        }
    }, 1000);

    // Recent Sales toggle functionality
    const toggleButton = document.getElementById('toggle-recent-sales');
    const toggleText = document.getElementById('toggle-text');
    const salesContent = document.getElementById('recent-sales-content');
    const toggleIcon = toggleButton.querySelector('i');

    if (toggleButton && salesContent) {
        // Initialize with content hidden
        toggleText.textContent = '<?php echo __("បង្ហាញ"); ?>';
        toggleIcon.className = 'fas fa-eye-slash mr-1';
        toggleButton.classList.remove('text-gray-600');
        toggleButton.classList.add('text-gray-400');
        
        toggleButton.addEventListener('click', function() {
            const isHidden = salesContent.style.display === 'none';
            
            if (isHidden) {
                salesContent.style.display = 'block';
                toggleText.textContent = '<?php echo __("លាក់"); ?>';
                toggleIcon.className = 'fas fa-eye mr-1';
                toggleButton.classList.remove('text-gray-400');
                toggleButton.classList.add('text-gray-600');
            } else {
                salesContent.style.display = 'none';
                toggleText.textContent = '<?php echo __("បង្ហាញ"); ?>';
                toggleIcon.className = 'fas fa-eye-slash mr-1';
                toggleButton.classList.remove('text-gray-600');
                toggleButton.classList.add('text-gray-400');
            }
        });
    }

    // Function to toggle recent sales when header is clicked
    function toggleRecentSales() {
        const salesContent = document.getElementById('recent-sales-content');
        const toggleButton = document.getElementById('toggle-recent-sales');
        const toggleText = document.getElementById('toggle-text');
        const toggleIcon = toggleButton.querySelector('i');
        
        if (salesContent && salesContent.style.display === 'none') {
            salesContent.style.display = 'block';
            toggleText.textContent = '<?php echo __("លាក់"); ?>';
            toggleIcon.className = 'fas fa-eye mr-1';
            toggleButton.classList.remove('text-gray-400');
            toggleButton.classList.add('text-gray-600');
        }
    }
});

// Handle table actions
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('hour-btn')) {
        const targetId = e.target.dataset.target;
        const hour = e.target.dataset.hour;
        const input = document.getElementById(targetId);
        if (input) {
            input.value = hour + ':00';
            input.dispatchEvent(new Event('change'));
        }
    }
    if (e.target.classList.contains('add-time-btn') || e.target.closest('.add-time-btn')) {
        e.preventDefault();
        const btn = e.target.classList.contains('add-time-btn') ? e.target : e.target.closest('.add-time-btn');
        const tableId = btn.dataset.id;
        openAddTimeModal(tableId);
    }
    if (e.target.classList.contains('table-edit-link') || e.target.closest('.table-edit-link')) {
        e.preventDefault();
        const btn = e.target.classList.contains('table-edit-link') ? e.target : e.target.closest('.table-edit-link');
        const tableId = btn.dataset.id;
        const tableItem = document.querySelector(`.table-item[data-id="${tableId}"]`);
        if (tableItem) {
            const tableData = {
                id: tableItem.dataset.id,
                tableNumber: tableItem.dataset.tableNumber,
                name: tableItem.dataset.name,
                sportType: tableItem.dataset.sportType,
                startTime: tableItem.dataset.startTime ? tableItem.dataset.startTime.split(' ')[1]?.slice(0,5) : '12:00',
                endTime: '',
                dayType: tableItem.dataset.dayType,
                shiftType: tableItem.dataset.shiftType,
                minutes: tableItem.dataset.minutes,
                tableType: tableItem.dataset.tableType,
                discount: parseFloat(tableItem.dataset.discount) || 0
            };
            // Calculate end time
            const start = new Date('1970-01-01T' + tableData.startTime);
            const end = new Date(start.getTime() + parseInt(tableData.minutes) * 60000);
            tableData.endTime = end.toTimeString().slice(0, 5);
            openEditTableModal(tableData);
        }
    }
});
</script>

<?php endif; ?>

<?php include __DIR__ . '/../footer.php'; ?>
