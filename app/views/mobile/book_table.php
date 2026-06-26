<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Table - Sport Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@100..700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Kantumruy Pro', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .app-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px 20px 0 0;
            margin-top: 20px;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
        }
        .table-card {
            background: linear-gradient(145deg, #ffffff, #f8f9fa);
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .table-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .status-badge {
            border-radius: 12px;
            padding: 4px 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .book-btn {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        .book-btn:hover {
            background: linear-gradient(135deg, #4338ca, #6d28d9);
            transform: scale(1.02);
        }
        .modal-content {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 20px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- App Header -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-4 shadow-lg">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <i class="fas fa-table-tennis text-2xl"></i>
                <h1 class="text-xl font-bold">Sport Tables</h1>
            </div>
        </div>
    </div>

    <div class="app-container mx-auto px-4 py-6 max-w-md">
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Book Your Table</h2>
            <p class="text-gray-600">Choose your preferred sport table</p>
        </div>

        <?php
        if (!class_exists('Setting')) {
            require_once __DIR__ . '/../models/Setting.php';
        }
        $setting = new Setting();
        $pricePerMinute = $setting->getValue('table_booking_price_per_minute');
        if (empty($pricePerMinute)) $pricePerMinute = '0.10';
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
        ?>

        <div class="space-y-4">
            <?php foreach ($tables as $table): ?>
                <div class="table-card p-4 <?php echo ($table['status'] ?? 'available') === 'available' ? 'border-l-4 border-green-400' : (($table['status'] ?? 'available') === 'booked' ? 'border-l-4 border-yellow-400' : 'border-l-4 border-blue-400'); ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800 flex items-center">
                                <i class="fas fa-table-tennis mr-2 text-blue-500"></i>
                                <?php echo htmlspecialchars($table['name']); ?>
                            </h3>
                            <p class="text-gray-600 text-sm flex items-center mt-1">
                                <i class="fas fa-clock mr-1"></i>
                                <?php echo htmlspecialchars($table['sport_type']); ?> - <?php echo $table['minutes']; ?> min
                            </p>
                        </div>
                        <span class="status-badge <?php echo ($table['status'] ?? 'available') === 'available' ? 'bg-green-100 text-green-800' : (($table['status'] ?? 'available') === 'booked' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'); ?>">
                            <i class="fas <?php echo ($table['status'] ?? 'available') === 'available' ? 'fa-check-circle' : (($table['status'] ?? 'available') === 'booked' ? 'fa-clock' : 'fa-play-circle'); ?> mr-1"></i>
                            <?php echo ucfirst($table['status'] ?? 'available'); ?>
                        </span>
                    </div>

                    <?php 
                    // Price will be calculated based on selected date and duration
                    ?>
                    <div class="flex justify-between items-center mb-3">
                        <p class="text-gray-700 font-semibold flex items-center">
                            <i class="fas fa-money-bill-wave mr-2 text-green-500"></i>
                            Price: Calculated based on date and duration
                        </p>
                    </div>

                    <?php if (($table['status'] ?? 'available') === 'available'): ?>
                        <button onclick="openBookingModal(<?php echo $table['id']; ?>, '<?php echo htmlspecialchars($table['name']); ?>')" class="book-btn w-full text-white py-3 px-4 font-semibold transition-all flex items-center justify-center">
                            <i class="fas fa-calendar-check mr-2"></i>
                            Book Now
                        </button>
                    <?php elseif (($table['status'] ?? 'available') === 'booked'): ?>
                        <div class="bg-yellow-50 p-3 rounded-lg">
                            <p class="text-sm text-yellow-800 flex items-center">
                                <i class="fas fa-user mr-2"></i>
                                Booked by: <?php echo htmlspecialchars($table['booked_by'] ?? ''); ?>
                            </p>
                            <p class="text-sm text-yellow-600 flex items-center mt-1">
                                <i class="fas fa-phone mr-2"></i>
                                <?php echo htmlspecialchars($table['phone'] ?? ''); ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="bg-blue-50 p-3 rounded-lg">
                            <p class="text-sm text-blue-800 flex items-center">
                                <i class="fas fa-play mr-2"></i>
                                Currently in use
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="modal-content p-6 w-full max-w-sm">
            <h2 class="text-xl font-bold mb-4 flex items-center" id="modal-title">
                <i class="fas fa-calendar-plus mr-2 text-blue-500"></i>
                Book Table
            </h2>
            <form id="booking-form" method="post" action="?action=process_booking">
                <input type="hidden" name="table_id" id="table_id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                        <i class="fas fa-user mr-2 text-gray-500"></i>
                        Your Name
                    </label>
                    <input type="text" name="booked_by" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                        <i class="fas fa-calendar mr-2 text-gray-500"></i>
                        Booking Date
                    </label>
                    <input type="date" name="booking_date" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                        <i class="fas fa-clock mr-2 text-gray-500"></i>
                        Start Time
                    </label>
                    <input type="time" name="start_time" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1 flex items-center">
                        <i class="fas fa-hourglass-half mr-2 text-gray-500"></i>
                        Duration (Hours)
                    </label>
                    <input type="number" name="duration_hours" min="0.5" step="0.5" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div class="mb-4">
                    <p class="text-gray-700 font-semibold" id="calculated-price">Price: Select date and duration</p>
                </div>
                <div class="flex space-x-2">
                    <button type="button" onclick="closeBookingModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-800 py-3 px-4 rounded-lg font-semibold transition-all flex items-center justify-center">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 book-btn text-white py-3 px-4 font-semibold transition-all flex items-center justify-center">
                        <i class="fas fa-check mr-2"></i>
                        Book
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const prices = {
            normal: <?php echo json_encode($normalPricePerHour); ?>,
            weekend: <?php echo json_encode($weekendPricePerHour); ?>,
            holiday: <?php echo json_encode($holidayPricePerHour); ?>
        };
        const currencySymbol = '<?php echo $currencySymbol; ?>';

        function getDayType(date) {
            const d = new Date(date);
            const day = d.getDay(); // 0=Sun, 6=Sat
            if (day === 0 || day === 6) return 'weekend';
            // For holiday, check if it's a holiday. For now, assume no holiday.
            return 'normal';
        }

        function calculatePrice() {
            const date = document.querySelector('input[name="booking_date"]').value;
            const duration = parseFloat(document.querySelector('input[name="duration_hours"]').value) || 0;
            if (!date || duration <= 0) {
                document.getElementById('calculated-price').textContent = 'Price: Select date and duration';
                return;
            }
            const dayType = getDayType(date);
            const pricePerHour = prices[dayType];
            const total = pricePerHour * duration;
            document.getElementById('calculated-price').textContent = `Price: ${currencySymbol}${total.toFixed(2)} (${dayType})`;
        }

        document.querySelector('input[name="booking_date"]').addEventListener('change', calculatePrice);
        document.querySelector('input[name="duration_hours"]').addEventListener('input', calculatePrice);

        function openBookingModal(tableId, tableName) {
            document.getElementById('table_id').value = tableId;
            document.getElementById('modal-title').textContent = 'Book ' + tableName;
            document.getElementById('booking-modal').classList.remove('hidden');
        }

        function closeBookingModal() {
            document.getElementById('booking-modal').classList.add('hidden');
        }
    </script>
</body>
</html>