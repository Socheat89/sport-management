<?php
$start_time_raw = $table['start_time'] ?? '';
$start_time = '';
if (!empty($start_time_raw)) {
    $start_time = date('H:i', strtotime($start_time_raw));
} else {
    $start_time = '12:00'; // Default start time
}
$end_time = '';
if (!empty($start_time_raw)) {
    $start = strtotime($start_time_raw);
    if ($start !== false && !empty($table['minutes'])) {
        $end = $start + ($table['minutes'] * 60); // minutes to seconds
        $end_time = date('H:i', $end);
    }
}

// Calculate price
if (!class_exists('Setting')) {
    require_once __DIR__ . '/../models/Setting.php';
}
$setting = new Setting();
$bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
$exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
$weekendPricePerHour = $setting->getValue('table_booking_price_weekend_per_hour');
if (empty($weekendPricePerHour)) $weekendPricePerHour = '6.00';
$holidayPricePerHour = $setting->getValue('table_booking_price_holiday_per_hour');
if (empty($holidayPricePerHour)) $holidayPricePerHour = '8.00';
if ($bookingCurrency === 'riel') {
    $weekendPricePerHour *= $exchangeRate;
    $holidayPricePerHour *= $exchangeRate;
}
$currencySymbol = $bookingCurrency === 'riel' ? '៛' : '$';

$shiftPrice = 0;
if (!empty($table['shift_id'])) {
    $shiftPrice = $setting->getValue('shift_price_' . $table['shift_id']);
    if (empty($shiftPrice)) $shiftPrice = 0;
}
$dayTypePrice = 0;
if ($table['day_type'] === 'weekend') {
    $dayTypePrice = $weekendPricePerHour;
} elseif ($table['day_type'] === 'holiday') {
    $dayTypePrice = $holidayPricePerHour;
}
$totalPricePerHour = $shiftPrice + $dayTypePrice;
$totalPrice = $totalPricePerHour * ($table['minutes'] / 60);
?>
<div class="max-w-2xl mx-auto p-4">
  <h2 class="text-2xl font-semibold mb-4">Edit Table</h2>
  <form method="POST" action="?action=edit_table" class="space-y-4">
    <input type="hidden" name="id" value="<?= htmlspecialchars($table['id']) ?>">

    <div>
      <label class="block text-sm font-medium text-gray-700">Sport</label>
      <select name="sport_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        <option value="football" <?= $table['sport_type'] === 'football' ? 'selected' : '' ?>>Football</option>
        <option value="volleyball" <?= $table['sport_type'] === 'volleyball' ? 'selected' : '' ?>>Volleyball</option>
      </select>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Name</label>
      <input type="text" name="name" required value="<?= htmlspecialchars($table['name']) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" />
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Start Time</label>
      <input type="time" name="start_time" required value="<?= htmlspecialchars($start_time) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" />
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">End Time</label>
      <input type="time" name="end_time" required value="<?= htmlspecialchars($end_time) ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" />
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Day Type</label>
      <select name="day_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        <option value="normal" <?= $table['day_type'] === 'normal' ? 'selected' : '' ?>>Normal</option>
        <option value="weekend" <?= $table['day_type'] === 'weekend' ? 'selected' : '' ?>>Weekend</option>
        <option value="holiday" <?= $table['day_type'] === 'holiday' ? 'selected' : '' ?>>Holiday</option>
      </select>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">Shift</label>
      <select name="shift_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        <option value="">Select Shift</option>
        <?php foreach($shifts as $shift): ?>
        <option value="<?= $shift['id'] ?>" <?= ($table['shift_id'] ?? 0) == $shift['id'] ? 'selected' : '' ?>><?= htmlspecialchars($shift['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="bg-green-50 border border-green-200 rounded-lg p-3">
      <p class="text-sm text-green-700 font-medium">Total Price: <?= $currencySymbol . number_format($totalPrice, 2) ?> (<?= number_format($table['minutes'] / 60, 1) ?>h)</p>
    </div>

    <div class="flex items-center space-x-3">
      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Save Table</button>
      <a href="?action=schedule" class="text-sm text-gray-600">Cancel</a>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startTimeInput = document.querySelector('input[name="start_time"]');
    const endTimeInput = document.querySelector('input[name="end_time"]');
    const minutes = <?= json_encode($table['minutes'] ?? 120) ?>;

    function updateEndTime() {
        const startTime = startTimeInput.value;
        if (startTime) {
            const start = new Date('1970-01-01T' + startTime + ':00');
            const end = new Date(start.getTime() + minutes * 60000);
            const endTime = end.toTimeString().slice(0, 5);
            endTimeInput.value = endTime;
        }
    }

    startTimeInput.addEventListener('change', updateEndTime);
    // Initial update
    updateEndTime();
});
</script>
