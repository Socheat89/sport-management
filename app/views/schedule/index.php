<?php include __DIR__ . '/../header.php'; ?>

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

// Get detailed table size prices
$tableSizePrices = [];
$sizes = ['small', 'front_middle', 'large_back'];
$dayTypes = ['normal', 'weekend', 'holiday'];
foreach ($sizes as $size) {
    foreach ($dayTypes as $day) {
        $key = 'table_size_' . $size . '_price_' . $day;
        $price = $setting->getValue($key);
        if (empty($price)) {
            // Fallback to base price
            $baseKey = 'table_size_' . $size . '_price';
            $price = $setting->getValue($baseKey);
            if (empty($price)) {
                // Default prices
                $defaults = [
                    'small' => ['normal' => '3.00', 'weekend' => '4.00', 'holiday' => '5.00'],
                    'front_middle' => ['normal' => '4.00', 'weekend' => '5.00', 'holiday' => '6.00'],
                    'large_back' => ['normal' => '5.00', 'weekend' => '6.00', 'holiday' => '7.00']
                ];
                $price = $defaults[$size][$day] ?? '3.00';
            }
        }
        if ($bookingCurrency === 'riel') {
            $price *= $exchangeRate;
        }
        $tableSizePrices[$size][$day] = floatval($price);
    }
}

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
$tableSizePrices = [
    'small' => $smallPricePerHour,
    'front_middle' => $frontMiddlePricePerHour,
    'large_back' => $largeBackPricePerHour
];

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

?>

<?php $sessionOpenedAt = isset($_SESSION['schedule_session']) ? strtotime($_SESSION['schedule_session']['opened_at']) : null; ?>

<?php if (isset($_SESSION['schedule_session'])): ?>
<div class="bg-blue-100 p-4 rounded mb-6">
    <div class="flex justify-between items-start">
        <div>
            <h3 class="font-bold"><?php echo __('Current Session'); ?></h3>
            <p><?php echo __('Sport:'); ?> <?php echo htmlspecialchars($_SESSION['schedule_session']['sport_type']); ?></p>
            <p><?php echo __('Shift:'); ?> <?php echo htmlspecialchars($_SESSION['schedule_session']['shift_name'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($_SESSION['schedule_session']['shift_start'] ?? ''); ?> - <?php echo htmlspecialchars($_SESSION['schedule_session']['shift_end'] ?? ''); ?>)</p>
            <p><?php echo __('Opened by:'); ?> <?php echo htmlspecialchars($_SESSION['schedule_session']['opener']); ?></p>
            <p><?php echo __('Opened at:'); ?> <?php echo htmlspecialchars($_SESSION['schedule_session']['opened_at']); ?></p>
            <p><?php echo __('Elapsed Time:'); ?> <span id="session-timer">00:00:00</span></p>
        </div>
        <form method="post" action="?action=close_schedule_session" onsubmit="return confirm('<?php echo addslashes(__('Close this session?')); ?>');">
            <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded"><?php echo __('Close Session'); ?></button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold"><?php echo __('Sport Management'); ?></h1>
    <a href="?action=dashboard" class="inline-block bg-gray-700 text-white px-4 py-2 rounded-md"><?php echo __('Back to Dashboard'); ?></a>
</div>

        <div class="grid grid-cols-3 gap-4 mb-6 justify-center">
            <?php for ($i = 1; $i <= $maxTable; $i++): ?>
                <?php $isUsed = in_array($i, $usedNumbers); ?>
                <div class="text-center relative <?php echo $isUsed ? 'opacity-50' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($tableImages[$i]); ?>" alt="<?php echo htmlspecialchars($tableNames[$i]); ?>" class="w-full h-32 object-cover rounded-lg <?php echo $isUsed ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'; ?> mx-auto" <?php if (!$isUsed): ?>onclick="openAddTableModal(<?php echo $i; ?>, '<?php echo addslashes(htmlspecialchars($tableNames[$i])); ?>')"<?php endif; ?>>
                    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-black bg-opacity-50 text-white text-lg font-bold px-2 py-1 rounded"><?php echo $i; ?></div>
                </div>
            <?php endfor; ?>
        </div>

        <?php if (!empty($tables)): ?>
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-lg font-semibold mb-4"><?php echo __('Tables List'); ?></h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($tables as $t): ?>
                    <?php
                    $shiftPrice = 0;
                    if (!empty($t['shift_id']) && !empty($t['table_size'])) {
                        $shiftPrice = $setting->getValue('shift_price_' . $t['shift_id'] . '_' . $t['table_size']);
                        if (empty($shiftPrice)) $shiftPrice = 0;
                        else $shiftPrice = floatval($shiftPrice);
                        if ($bookingCurrency === 'riel') {
                            $shiftPrice *= $exchangeRate;
                        }
                    }
                    if ($shiftPrice == 0) {
                        // Use detailed table size price based on day_type
                        $dayType = $t['day_type'] ?? 'normal';
                        $tableSizePrice = $tableSizePrices[$t['table_size']][$dayType] ?? 0;
                        $shiftPrice = $tableSizePrice;
                    }
                    $totalPricePerHour = $shiftPrice;
                    $totalPrice = $totalPricePerHour * ($t['minutes'] / 60);

                    // Get added times and calculate additional price and minutes
                    $tableTimes = $tableModel->getTableTimes($t['id']);
                    $additionalMinutes = 0;
                    $additionalPrice = 0;
                    foreach ($tableTimes as $time) {
                        $start = strtotime($time['start_time']);
                        $end = strtotime($time['end_time']);
                        $durationMinutes = round(($end - $start) / 60);
                        $durationHours = $durationMinutes / 60;
                        $additionalMinutes += $durationMinutes;
                        $timePricePerHour = $totalPricePerHour;
                        if (!empty($time['shift_id']) && !empty($t['table_size'])) {
                            $timeShiftPrice = $setting->getValue('shift_price_' . $time['shift_id'] . '_' . $t['table_size']);
                            if (!empty($timeShiftPrice)) {
                                $timeShiftPrice = floatval($timeShiftPrice);
                                if ($bookingCurrency === 'riel') {
                                    $timeShiftPrice *= $exchangeRate;
                                }
                                $timePricePerHour = $timeShiftPrice;
                            }
                        }
                        if ($timePricePerHour == $totalPricePerHour && $timePricePerHour == 0) {
                            // Use detailed table size price based on day_type
                            $dayType = $t['day_type'] ?? 'normal';
                            $timePricePerHour = $tableSizePrices[$t['table_size']][$dayType] ?? 0;
                        }
                        $additionalPrice += $timePricePerHour * $durationHours;
                    }
                    $totalMinutes = $t['minutes'] + $additionalMinutes;
                    $totalPrice += $additionalPrice;
                    $originalPrice = $totalPricePerHour * ($t['minutes'] / 60);
                    $originalMinutes = $t['minutes'];
                    $addedPrice = $additionalPrice;
                    $addedMinutes = $additionalMinutes;
                    ?>
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow duration-200 table-item" data-id="<?= $t['id'] ?>" data-minutes="<?= intval($totalMinutes) ?>" data-start-time="<?= $t['start_time'] ?>" data-running="<?= $t['is_running'] ?>" data-status="<?= $t['status'] ?? 'available' ?>">
                        <div class="mb-3">
                            <div class="font-semibold text-gray-800 text-lg flex items-center justify-between">
                                <div class="flex items-center">
                                    <i class="fas fa-table-tennis mr-2 text-blue-500"></i>
                                    <?= htmlspecialchars($t['name']) ?> <span class="text-sm text-gray-500 ml-1">(<?= htmlspecialchars($t['sport_type']) ?>)</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <!-- Add time button -->
                                    <button class="add-time-btn text-green-600 hover:text-green-800 p-1 rounded transition-colors" data-id="<?= $t['id'] ?>" title="Add Time"><i class="fas fa-plus"></i></button>
                                    <?php if (!empty($t['booked_by']) || $t['is_running']): ?>
                                    <form method="post" action="?action=stop_table" class="inline" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-orange-600 hover:text-orange-800 p-1 rounded transition-colors" title="<?php echo __('Stop Table'); ?>"><i class="fas fa-stop"></i> <?php echo __('Stop'); ?></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-sm text-gray-600 mt-1"><?php echo __('Hours:'); ?> <span class="text-green-600"><?php echo number_format($originalMinutes / 60, 1); ?>h</span> + <span class="text-blue-600"><?php echo number_format($addedMinutes / 60, 1); ?>h</span> = <span class="font-semibold"><?php echo number_format($totalMinutes / 60, 1); ?>h</span> | <?php echo __('Size:'); ?> <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $t['table_size']))) ?></div>
                            <div class="text-sm text-green-700 font-medium mt-1"><?php echo __('Total Price:'); ?> <span class="text-green-600"><?php echo $currencySymbol . number_format($originalPrice, 2); ?></span> + <span class="text-blue-600"><?php echo $currencySymbol . number_format($addedPrice, 2); ?></span> = <span class="font-bold"><?php echo $currencySymbol . number_format($totalPrice, 2); ?></span></div>
                            <?php if (($t['status'] ?? 'available') === 'booked'): ?>
                                <div class="text-sm text-purple-700 mt-1"><?php echo __('Booked by:'); ?> <?= htmlspecialchars($t['booked_by'] ?? '') ?> (<?= htmlspecialchars($t['phone'] ?? '') ?>)</div>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <!-- Start Booked button removed -->
                            </div>
                            <!-- Desktop actions -->
                            <div class="hidden md:flex items-center gap-2">
                                <button class="table-edit-link text-blue-600 hover:text-blue-800 p-1 rounded transition-colors" data-id="<?= $t['id'] ?>" title="<?php echo __('Edit'); ?>"><i class="fas fa-edit"></i></button>
                                <form method="post" action="?action=duplicate_table" class="inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="text-purple-600 hover:text-purple-800 p-1 rounded transition-colors" title="<?php echo __('Duplicate Table'); ?>"><i class="fas fa-copy"></i></button>
                                </form>
                                <a href="?action=print_table_receipt&id=<?= $t['id'] ?>" target="_blank" class="text-green-600 hover:text-green-800 p-1 rounded transition-colors" title="<?php echo __('Print Receipt'); ?>"><i class="fas fa-print"></i></a>
                                <?php if (!empty($t['booked_by']) || $t['is_running']): ?>
                                <form method="post" action="?action=stop_table" class="inline" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="text-orange-600 hover:text-orange-800 p-1 rounded transition-colors" title="<?php echo __('Stop Table'); ?>"><i class="fas fa-stop"></i></button>
                                </form>
                                <?php endif; ?>
                                <form method="post" action="?action=delete_table" onsubmit="return openDeleteModal(<?= $t['id'] ?>);">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800 p-1 rounded transition-colors" title="<?php echo __('Delete'); ?>"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                            <!-- Mobile actions -->
                            <div class="md:hidden relative">
                                <button class="mobile-actions-btn p-1 text-gray-600 hover:text-gray-800 transition-colors" data-id="<?= $t['id'] ?>"><i class="fa-solid fa-ellipsis-v"></i></button>
                                <div class="mobile-actions-menu hidden absolute right-0 top-full bg-white border rounded shadow p-2 z-10 min-w-max" data-id="<?= $t['id'] ?>">
                                    <button class="table-edit-link text-blue-600 py-1 px-2 hover:bg-blue-50 rounded transition-colors w-full text-left" data-id="<?= $t['id'] ?>"><?php echo __('Edit'); ?></button>
                                    <form method="post" action="?action=duplicate_table">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-purple-600 py-1 px-2 hover:bg-purple-50 rounded transition-colors w-full text-left"><i class="fas fa-copy mr-1"></i><?php echo __('Duplicate'); ?></button>
                                    </form>
                                    <a href="?action=print_table_receipt&id=<?= $t['id'] ?>" target="_blank" class="text-green-600 py-1 px-2 hover:bg-green-50 rounded transition-colors block"><i class="fas fa-print mr-1"></i><?php echo __('Print Receipt'); ?></a>
                                    <?php if (!empty($t['booked_by']) || $t['is_running']): ?>
                                    <form method="post" action="?action=stop_table" onsubmit="return openStopModal(<?= $t['id'] ?>);">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-orange-600 py-1 px-2 hover:bg-orange-50 rounded transition-colors w-full text-left"><i class="fas fa-stop mr-1"></i><?php echo __('Stop Table'); ?></button>
                                    </form>
                                    <?php endif; ?>
                                    <form method="post" action="?action=delete_table" onsubmit="return openDeleteModal(<?= $t['id'] ?>);">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="text-red-600 py-1 px-2 hover:bg-red-50 rounded transition-colors w-full text-left"><?php echo __('Delete'); ?></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?><div class="md:grid md:grid-cols-2 md:gap-6">
    <!-- Left: Tables -->
</div>

<?php if (!isset($_SESSION['schedule_session'])): ?>
<!-- Modal for opening session -->
<div id="open-session-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold"><?php echo __('Open Session for Sports Table'); ?></h2>
            <a href="?action=dashboard" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</a>
        </div>
        <form id="open-session-form" action="?action=open_schedule_session" method="post">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Select Sport'); ?></label>
                <select name="sport_type" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="football"><?php echo __('Football'); ?></option>
                    <option value="volleyball"><?php echo __('Volleyball'); ?></option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Select Shift'); ?></label>
                <select name="shift_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    <option value=""><?php echo __('Choose a shift'); ?></option>
                    <?php foreach ($activeShifts as $shift): ?>
                        <option value="<?php echo $shift['id']; ?>"><?php echo htmlspecialchars($shift['name'] . ' (' . $shift['start_time'] . ' - ' . $shift['end_time'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Day Type'); ?></label>
                <select name="day_type" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="normal"><?php echo __('Normal'); ?></option>
                    <option value="weekend"><?php echo __('Weekend'); ?></option>
                    <option value="holiday"><?php echo __('Holiday'); ?></option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Opener'); ?></label>
                <p class="px-3 py-2 border border-gray-300 rounded-md bg-gray-100"><?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?></p>
                <input type="hidden" name="opener" value="<?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?>">
            </div>
            <div class="flex justify-end gap-3">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded"><?php echo __('Open Session'); ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal for adding table -->
<div id="add-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold"><?php echo __('Add Table'); ?></h2>
            <button onclick="closeAddTableModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <form action="?action=add_table" method="post">
            <input type="hidden" name="table_number" id="table_number" value="">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Name'); ?></label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Table Size'); ?></label>
                <select name="table_size" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="small"><?php echo __('Small Table'); ?></option>
                    <option value="front_middle"><?php echo __('Front Middle Table'); ?></option>
                    <option value="large_back"><?php echo __('Large Back Table'); ?></option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Start Time'); ?></label>
                <input type="time" name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('End Time'); ?></label>
                <input type="time" name="end_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeAddTableModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded"><?php echo __('Cancel'); ?></button>
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded"><?php echo __('Add Table'); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for adding time -->
<div id="add-time-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold">Add Time</h2>
            <button onclick="closeAddTimeModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <form action="?action=add_table_time" method="post">
            <input type="hidden" name="table_id" id="time_table_id" value="">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Start Time</label>
                <input type="time" name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">End Time</label>
                <input type="time" name="end_time" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select Shift</option>
                    <?php foreach ($activeShifts as $shift): ?>
                        <option value="<?php echo $shift['id']; ?>"><?php echo htmlspecialchars($shift['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeAddTimeModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded">Cancel</button>
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Add Time</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for stopping table -->
<div id="stop-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold">បញ្ចប់តារាង</h2>
            <button onclick="closeStopModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <p class="mb-4">តើអ្នកពិតជាចង់បញ្ចប់តារាងនេះទេ?</p>
        <form id="stop-table-form" action="?action=stop_table" method="post">
            <input type="hidden" name="id" id="stop_table_id" value="">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeStopModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded">បោះបង់</button>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded">បញ្ចប់តារាង</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for deleting table -->
<div id="delete-table-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold">លុបតារាង</h2>
            <button onclick="closeDeleteModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <p class="mb-4">តើអ្នកពិតជាចង់លុបតារាងនេះទេ?</p>
        <form id="delete-table-form" action="?action=delete_table" method="post">
            <input type="hidden" name="id" id="delete_table_id" value="">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded">បោះបង់</button>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded">លុបតារាង</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>

<?php if (!isset($_SESSION['schedule_session'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show the modal on page load if no session
    const modal = document.getElementById('open-session-modal');
    modal.style.display = 'flex';
});
</script>
<?php endif; ?>

<script>
function openAddTableModal(number, name) {
    document.getElementById('table_number').value = number;
    document.querySelector('#add-table-modal input[name="name"]').value = name;
    const modal = document.getElementById('add-table-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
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
</script>

<?php if (isset($_SESSION['schedule_session']) && $sessionOpenedAt): ?>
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
});

// Handle table actions
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('add-time-btn') || e.target.closest('.add-time-btn')) {
        e.preventDefault();
        const btn = e.target.classList.contains('add-time-btn') ? e.target : e.target.closest('.add-time-btn');
        const tableId = btn.dataset.id;
        openAddTimeModal(tableId);
    }
});
</script>
<?php endif; ?>