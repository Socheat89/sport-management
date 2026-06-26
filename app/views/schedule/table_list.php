<?php include __DIR__ . '/../header.php'; ?>

<?php
// Get price settings for display
if (!class_exists('Setting')) {
    require_once __DIR__ . '/../models/Setting.php';
}
$setting = new Setting();
$bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
$exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
$currencySymbol = $bookingCurrency === 'riel' ? '៛' : '$';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-3xl font-bold text-gray-800">បញ្ចីតារាង</h1>
    <a href="?action=dashboard" class="inline-block bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition duration-200">
        <i class="fas fa-arrow-left mr-2"></i>ត្រឡប់ទៅ Dashboard
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
    <?php echo htmlspecialchars($_SESSION['success']); ?>
    <?php unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
    <?php echo htmlspecialchars($_SESSION['error']); ?>
    <?php unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<?php if (!empty($tableSales) && is_iterable($tableSales)): ?>
<!-- Filter Form -->
<div class="bg-white p-4 rounded-lg shadow mb-6 border border-gray-200">
    <form method="GET" action="?action=table_list" class="flex items-center gap-4">
        <input type="hidden" name="action" value="table_list">
        <label for="filter" class="text-sm font-medium text-gray-700">ច្រោះតាមប្រភេទថ្ងៃ:</label>
        <select name="filter" id="filter" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>ទាំងអស់</option>
            <option value="normal" <?php echo $filter === 'normal' ? 'selected' : ''; ?>>ថ្ងៃធម្មតា</option>
            <option value="weekend" <?php echo $filter === 'weekend' ? 'selected' : ''; ?>>ចុងសប្ដាហ៍</option>
            <option value="holiday" <?php echo $filter === 'holiday' ? 'selected' : ''; ?>>ថ្ងៃឈប់សម្រាក</option>
        </select>
        <label for="sort" class="text-sm font-medium text-gray-700">តម្រៀបតាម:</label>
        <select name="sort" id="sort" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <option value="count_desc" <?php echo $sort === 'count_desc' ? 'selected' : ''; ?>>ចំនួនការលក់ (ច្រើនទៅតិច)</option>
            <option value="month_asc" <?php echo $sort === 'month_asc' ? 'selected' : ''; ?>>ខែ (តូចទៅធំ)</option>
            <option value="month_desc" <?php echo $sort === 'month_desc' ? 'selected' : ''; ?>>ខែ (ធំទៅតូច)</option>
        </select>
        <?php if ($filter !== 'all' || $sort !== 'month_desc'): ?>
            <a href="?action=table_list" class="text-sm text-blue-600 hover:text-blue-800">លុបច្រោះ</a>
        <?php endif; ?>
    </form>
</div>

<?php
// Group sales by month and date
$groupedByMonth = [];
foreach ($tableSales as $sale) {
    $month = date('m-Y', strtotime($sale['start_time']));
    $date = date('d-m-Y', strtotime($sale['start_time']));
    $groupedByMonth[$month][$date][] = $sale;
}

// Calculate total sales per month and sort months
$monthCounts = [];
foreach ($groupedByMonth as $month => $dates) {
    $monthCounts[$month] = array_sum(array_map('count', $dates));
}

if ($sort === 'month_asc') {
    ksort($monthCounts); // Sort months by month name ascending (small to large)
} elseif ($sort === 'month_desc') {
    krsort($monthCounts); // Sort months by month name descending (large to small)
} else {
    arsort($monthCounts); // Sort months by total sales descending (large months first)
}
?>

<?php foreach ($monthCounts as $month => $count): ?>
    <?php $dates = $groupedByMonth[$month]; ?>
    <?php krsort($dates); // Sort dates within month descending ?>
    <div class="mb-10">
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-8 py-5 rounded-t-2xl shadow-lg">
            <h2 class="text-2xl font-bold text-white flex items-center">
                <i class="fas fa-calendar-alt mr-4 text-3xl"></i>ខែ <?php echo $month; ?> <span class="ml-2 text-lg font-normal"> (<?php echo $count; ?> ការលក់)</span>
            </h2>
        </div>
        <?php foreach ($dates as $date => $sales): ?>
        <div class="bg-white rounded-b-2xl shadow-xl border border-gray-200 overflow-hidden mb-6">
            <div class="bg-blue-50 px-6 py-4 border-l-4 border-blue-500">
                <h3 class="text-xl font-semibold text-blue-800 flex items-center">
                    <i class="fas fa-calendar-day mr-3 text-blue-600"></i>ថ្ងៃទី <?php echo $date; ?>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-gray-100 to-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">ឈ្មោះតារាង</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">ប្រភេទថ្ងៃ</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">ពេលវេលា</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">ម៉ោងបង្កើត</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">រយៈពេល</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">តម្លៃ/ម៉ោង</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">តម្លៃសរុប</th>
                            <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">អ្នកបើកវគ្គ</th>
                            <th class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php $rowIndex = 0; ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr class="hover:bg-blue-50 transition duration-300 <?php echo $rowIndex % 2 == 0 ? 'bg-gray-50' : ''; ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-table text-blue-600"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($sale['table_name'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo ($sale['day_type'] ?? 'normal') === 'holiday' ? 'bg-red-100 text-red-800' : (($sale['day_type'] ?? 'normal') === 'weekend' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); ?>">
                                        <?php echo htmlspecialchars(ucfirst($sale['day_type'] ?? 'normal')); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="space-y-1">
                                        <div class="flex items-center text-xs text-gray-600">
                                            <i class="fas fa-play text-green-500 mr-1"></i>
                                            <?php 
                                            if (!empty($sale['start_time'])) {
                                                $startDateTime = strtotime($sale['start_time']);
                                                echo date('h:i A', $startDateTime);
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </div>
                                        <div class="flex items-center text-xs text-gray-600">
                                            <i class="fas fa-stop text-red-500 mr-1"></i>
                                            <?php 
                                            if (!empty($sale['stop_time'])) {
                                                $stopDateTime = strtotime($sale['stop_time']);
                                                echo date('h:i A', $stopDateTime);
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php 
                                    if (!empty($sale['created_at'])) {
                                        $createdDateTime = strtotime($sale['created_at']);
                                        echo date('h:i A', $createdDateTime);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="font-medium">
                                        <?php 
                                        $minutes = $sale['duration_minutes'] ?? 0;
                                        $hours = floor($minutes / 60);
                                        $remainingMinutes = $minutes % 60;
                                        if ($hours > 0) {
                                            echo $hours . " ម៉ោង";
                                            if ($remainingMinutes > 0) {
                                                echo " " . $remainingMinutes . " នាទី";
                                            }
                                        } else {
                                            echo $minutes . " នាទី";
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php
                                    // Derive shift-based price/hour breakdown across start->stop
                                    $startTs = !empty($sale['start_time']) ? strtotime($sale['start_time']) : null;
                                    $stopTs = !empty($sale['stop_time'] ?? null) ? strtotime($sale['stop_time']) : null;
                                    if ($startTs && !$stopTs) {
                                        $mins = intval($sale['duration_minutes'] ?? 0);
                                        $stopTs = $startTs + ($mins * 60);
                                    }

                                    $breakdownLines = [];
                                    $computedOriginal = 0.0;
                                    $summaryRateParts = [];
                                    if ($startTs && $stopTs && $stopTs > $startTs) {
                                        // Determine day type (treat holiday as weekend for pricing keys)
                                        $dayType = $sale['day_type'] ?? 'normal';
                                        $dayTypeStr = ($dayType === 'holiday') ? 'weekend' : $dayType;

                                        // Heuristic to determine table type from name
                                        $tableNameTmp = $sale['table_name'] ?? '';
                                        $tableType = 'small';
                                        if (strpos($tableNameTmp, 'ធំ') !== false) {
                                            if (strpos($tableNameTmp, 'ក្រោយ') !== false) $tableType = 'big_back';
                                            elseif (strpos($tableNameTmp, 'មុខ') !== false) $tableType = 'big_front';
                                            else $tableType = 'big_back';
                                        }

                                        // Minute-by-minute accumulate by shift
                                        $shiftMinutes = ['morning' => 0, 'afternoon' => 0, 'night' => 0];
                                        for ($t = $startTs; $t < $stopTs; $t += 60) {
                                            $h = intval(date('H', $t));
                                            if ($h >= 6 && $h < 16) $shiftMinutes['morning']++;
                                            elseif ($h >= 16 && $h < 18) $shiftMinutes['afternoon']++;
                                            else $shiftMinutes['night']++;
                                        }

                                        // Pricing per hour per shift from settings with fallback multipliers
                                        $getShiftRate = function($shift) use ($setting, $tableType, $dayTypeStr, $bookingCurrency) {
                                            $key = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $shift;
                                            $rate = $setting->getValue($key);
                                            if ($rate === null || $rate === '') {
                                                $baseKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning';
                                                $base = $setting->getValue($baseKey);
                                                if ($base === null || $base === '') {
                                                    $normal = $setting->getValue('table_booking_price_normal_per_hour') ?: '5.00';
                                                    $weekend = $setting->getValue('table_booking_price_weekend_per_hour') ?: '6.00';
                                                    $holiday = $setting->getValue('table_booking_price_holiday_per_hour') ?: '8.00';
                                                    $base = ($dayTypeStr === 'weekend') ? $weekend : $normal;
                                                }
                                                $mult = ($shift === 'afternoon') ? 1.5 : (($shift === 'night') ? 2.0 : 1.0);
                                                $rate = floatval($base) * $mult;
                                            }
                                            $rate = floatval($rate);
                                            if ($bookingCurrency === 'riel') {
                                                $ex = $setting->getValue('exchange_rate') ?? 4000;
                                                $rate *= floatval($ex);
                                            }
                                            return $rate;
                                        };

                                        $labels = [
                                            'morning' => 'ពេលព្រឹក',
                                            'afternoon' => 'ពេលរសៀល',
                                            'night' => 'ពេលយប់'
                                        ];

                                        foreach ($shiftMinutes as $shift => $m) {
                                            if ($m <= 0) continue;
                                            $hrs = $m / 60.0;
                                            $rate = $getShiftRate($shift);
                                            $amount = $rate * $hrs;
                                            $computedOriginal += $amount;
                                            $summaryRateParts[] = $currencySymbol . number_format($rate, 2);
                                            $breakdownLines[] = sprintf('%s: %s%.2f/ម៉. × %.2f = %s%.2f',
                                                $labels[$shift],
                                                $currencySymbol,
                                                $rate,
                                                $hrs,
                                                $currencySymbol,
                                                $amount
                                            );
                                        }
                                    }
                                    ?>
                                    <div>
                                        <?php if (!empty($summaryRateParts)): ?>
                                            <div class="inline-flex flex-col items-center text-indigo-700 font-semibold text-sm md:text-base leading-tight gap-0.5">
                                                <?php foreach ($summaryRateParts as $idx => $rateStr): ?>
                                                    <?php if ($idx > 0): ?>
                                                        <div>/</div>
                                                    <?php endif; ?>
                                                    <div><?php echo htmlspecialchars($rateStr); ?></div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="font-semibold text-green-600"><?php echo $currencySymbol . number_format($sale['price_per_hour'] ?? 0, 2); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($breakdownLines)): ?>
                                            <div class="mt-1 text-xs text-gray-600 space-y-0.5">
                                                <?php foreach ($breakdownLines as $line): ?>
                                                    <div><?php echo htmlspecialchars($line); ?></div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-blue-600">
                                    <?php
                                    // Show the discounted breakdown like in index.php
                                    $originalPrice = $computedOriginal; // Use computed original price instead of stored
                                    $addedPrice = floatval($sale['added_price'] ?? 0);
                                    $discount = floatval($sale['discount'] ?? 0);
                                    $totalPrice = $originalPrice + $addedPrice - $discount;
                                    $totalPrice = max(0, $totalPrice);
                                    
                                    if ($addedPrice > 0) {
                                        echo $currencySymbol . number_format($originalPrice - $discount, 2) . ' + ' . $currencySymbol . number_format($addedPrice, 2) . ' = ' . $currencySymbol . number_format($totalPrice, 2);
                                    } else {
                                        echo $currencySymbol . number_format($totalPrice, 2);
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-user text-gray-600 text-xs"></i>
                                        </div>
                                        <?php echo htmlspecialchars($sale['processed_by'] ?? ''); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button onclick="printReceipt(<?php echo $sale['id']; ?>)" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition duration-200 shadow-md hover:shadow-lg" title="ព្រីនបង្កាន់ដៃ">
                                            <i class="fas fa-print mr-2"></i>ព្រីន
                                        </button>
                                        <?php if (isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin', 'super_admin'])): ?>
                                        <button onclick="confirmDelete(<?php echo $sale['id']; ?>, '<?php echo addslashes(htmlspecialchars($sale['table_name'])); ?>')" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition duration-200 shadow-md hover:shadow-lg" title="លុបការលក់តារាង">
                                            <i class="fas fa-trash mr-2"></i>លុប
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php $rowIndex++; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php if ($totalPages > 1): ?>
<div class="mt-6 flex justify-center">
    <div class="flex items-center space-x-1">
        <?php if ($page > 1): ?>
            <a href="?action=table_list&filter=<?php echo urlencode($filter); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $page - 1; ?>" class="px-3 py-2 bg-blue-500 text-white rounded-l hover:bg-blue-600 transition duration-200">
                <i class="fas fa-chevron-left"></i> មុន
            </a>
        <?php endif; ?>

        <?php
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($i = $start; $i <= $end; $i++):
        ?>
            <a href="?action=table_list&filter=<?php echo urlencode($filter); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $i; ?>" class="px-3 py-2 <?php echo $i == $page ? 'bg-blue-700' : 'bg-blue-500'; ?> text-white hover:bg-blue-600 transition duration-200">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?action=table_list&filter=<?php echo urlencode($filter); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $page + 1; ?>" class="px-3 py-2 bg-blue-500 text-white rounded-r hover:bg-blue-600 transition duration-200">
                បន្ទាប់ <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<div class="bg-white p-12 rounded-xl shadow-lg border border-gray-200 text-center">
    <div class="mx-auto w-32 h-32 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mb-6">
        <i class="fas fa-table text-6xl text-gray-400"></i>
    </div>
    <h3 class="text-2xl font-semibold text-gray-900 mb-2">មិនមានការលក់តារាងណាមួយទេ</h3>
    <p class="text-gray-600">សូមចាប់ផ្ដើមប្រើប្រាស់ប្រព័ន្ធដើម្បីមើលបញ្ចីការលក់តារាងនៅទីនេះ។</p>
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-md w-full mx-4">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-red-600">បញ្ជាក់ការលុប</h2>
            <button onclick="closeDeleteModal()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <div class="mb-4">
            <p class="text-gray-700">តើអ្នកពិតជាចង់លុបការលក់តារាង <span id="delete-table-name" class="font-semibold text-red-600"></span> ទេ?</p>
            <p class="text-sm text-gray-500 mt-2">សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។</p>
        </div>
        <form id="delete-form" action="?action=delete_table_sale" method="post">
            <input type="hidden" name="id" id="delete-sale-id" value="">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded hover:bg-gray-300 transition duration-200">បោះបង់</button>
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition duration-200">លុប</button>
            </div>
        </form>
    </div>
</div>

<script>
function printReceipt(saleId) {
    // Open print receipt for this sale
    window.open('?action=print_table_sale_receipt&id=' + saleId, '_blank');
}

function confirmDelete(saleId, tableName) {
    document.getElementById('delete-sale-id').value = saleId;
    document.getElementById('delete-table-name').textContent = tableName;
    document.getElementById('delete-modal').classList.remove('hidden');
    document.getElementById('delete-modal').classList.add('flex');
}

function closeDeleteModal() {
    document.getElementById('delete-modal').classList.add('hidden');
    document.getElementById('delete-modal').classList.remove('flex');
}
</script>

<?php include __DIR__ . '/../footer.php'; ?>