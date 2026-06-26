<?php include __DIR__ . '/header.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold"><?php echo __('System Settings'); ?></h1>
    <a href="?action=dashboard" class="inline-block bg-gray-700 text-white px-4 py-2 rounded-md"><?php echo __('Back to Dashboard'); ?></a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white p-6 rounded-lg shadow">
        <?php if (isset($_GET['saved'])): ?>
            <div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded">Settings saved (attempt completed).</div>
            <?php
            // show DB status for logo and exchange rate
            if (!class_exists('Setting') && file_exists(__DIR__ . '/../models/Setting.php')) {
                require_once __DIR__ . '/../models/Setting.php';
            }
            if (class_exists('Setting')) {
                $s = new Setting();
                $logo = $s->getLogo();
                if ($logo && !empty($logo['data'])) {
                    echo '<div class="text-sm text-gray-600 mb-4">Logo saved: ' . htmlspecialchars($logo['filename'] ?? 'unknown') . ' (' . strlen($logo['data']) . ' bytes)</div>';
                } else {
                    echo '<div class="text-sm text-gray-600 mb-4">No logo found in database.</div>';
                }
                // show session-based save status if available
                if (isset($_SESSION['settings_save_status'])) {
                    $st = $_SESSION['settings_save_status'];
                    if (!empty($st['exchange_saved'])) {
                        echo '<div class="text-sm text-gray-600 mb-2">Exchange rate saved to DB: ' . htmlspecialchars(($st['db_value'] ?? $_SESSION['exchange_rate'] ?? '')) . '</div>';
                    } else {
                        $reason = htmlspecialchars($st['reason'] ?? 'unknown');
                        echo '<div class="text-sm text-red-600 mb-2">Exchange rate NOT saved (reason: ' . $reason . '). DB value: ' . htmlspecialchars($st['db_value'] ?? 'NULL') . '</div>';
                    }
                    // clear status after display
                    unset($_SESSION['settings_save_status']);
                } else {
                    $er = $s->getValue('exchange_rate');
                    if ($er) {
                        echo '<div class="text-sm text-gray-600 mb-4">Exchange rate in DB: ' . htmlspecialchars($er) . '</div>';
                    } else {
                        echo '<div class="text-sm text-gray-600 mb-4">No exchange rate found in DB.</div>';
                    }
                }
                // show booking save status if available
                if (isset($_SESSION['booking_save_status'])) {
                    $bst = $_SESSION['booking_save_status'];
                    if ($bst['saved']) {
                        echo '<div class="text-sm text-gray-600 mb-2">Booking settings saved to DB.</div>';
                    } else {
                        $errors = implode('; ', $bst['errors']);
                        echo '<div class="text-sm text-red-600 mb-2">Booking settings NOT saved (errors: ' . htmlspecialchars($errors) . ').</div>';
                    }
                    // clear status after display
                    unset($_SESSION['booking_save_status']);
                }
                // show table prices save status if available
                if (isset($_SESSION['table_prices_save_status'])) {
                    $tpst = $_SESSION['table_prices_save_status'];
                    if ($tpst['saved']) {
                        echo '<div class="text-sm text-gray-600 mb-2">Table prices saved to DB.</div>';
                    } else {
                        $errors = implode('; ', $tpst['errors'] ?? []);
                        echo '<div class="text-sm text-red-600 mb-2">Table prices NOT saved (errors: ' . htmlspecialchars($errors) . ').</div>';
                    }
                    // clear status after display
                    unset($_SESSION['table_prices_save_status']);
                }
            }
        ?>
        <?php endif; ?>

        <!-- Nav Tabs -->
        <div class="mb-6">
            <nav class="flex space-x-4" id="settings-tabs">
                <?php $activeTab = $_GET['tab'] ?? 'general'; ?>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'general' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="general"><i class="fas fa-wrench mr-2"></i><?php echo __('General'); ?></button>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'currency' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="currency"><i class="fas fa-dollar-sign mr-2"></i><?php echo __('Currency'); ?></button>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'booking' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="booking"><i class="fas fa-calendar mr-2"></i><?php echo __('Booking'); ?></button>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'table-prices' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="table-prices"><i class="fas fa-table mr-2"></i><?php echo __('Table Prices'); ?></button>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'payment' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="payment"><i class="fas fa-credit-card mr-2"></i><?php echo __('Payment'); ?></button>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'shifts' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="shifts"><i class="fas fa-clock mr-2"></i><?php echo __('Shifts'); ?></button>
                <?php if ($_SESSION['user']['role'] === 'super_admin' || in_array('users', $_SESSION['user']['sidebar_permissions'] ?? [])): ?>
                <button class="tab-btn px-4 py-2 <?php echo $activeTab === 'users' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="users"><i class="fas fa-users mr-2"></i><?php echo __('Users'); ?></button>
                <?php endif; ?>
            </nav>
        </div>

        <!-- General Tab -->
        <div id="general-tab" class="tab-content <?php echo $activeTab !== 'general' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="tab" value="general">
                <div>
                    <label for="site_name" class="block text-sm font-medium text-gray-700"><?php echo __('Site Name'); ?></label>
                    <input type="text" id="site_name" name="site_name" value="<?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management Dashboard'); ?>" class="w-full px-3 py-2 border rounded-lg">
                </div>

                <div>
                    <label for="admin_email" class="block text-sm font-medium text-gray-700"><?php echo __('Admin Email'); ?></label>
                    <input type="email" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'admin@example.com'); ?>" class="w-full px-3 py-2 border rounded-lg">
                </div>

                <div>
                    <label for="language" class="block text-sm font-medium text-gray-700"><?php echo __('Language'); ?></label>
                    <select id="language" name="language" class="w-full px-3 py-2 border rounded-lg">
                        <option value="en" <?php echo ($_SESSION['language'] ?? 'km') === 'en' ? 'selected' : ''; ?>>English</option>
                        <option value="km" <?php echo ($_SESSION['language'] ?? 'km') === 'km' ? 'selected' : ''; ?>>Khmer (ខ្មែរ)</option>
                    </select>
                </div>

                <div>
                    <label for="full_weight" class="block text-sm font-medium text-gray-700"><?php echo __('Full Weight'); ?></label>
                    <?php
                    $fullWeightValue = $_SESSION['full_weight'] ?? '100';
                    if (class_exists('Setting')) {
                        $m = $m ?? new Setting();
                        $dbFullWeight = $m->getValue('full_weight');
                        if ($dbFullWeight !== null && $dbFullWeight !== '') {
                            $fullWeightValue = $dbFullWeight;
                        }
                    }
                    ?>
                    <input type="number" id="full_weight" name="full_weight" value="<?php echo htmlspecialchars($fullWeightValue); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                    <p class="text-sm text-gray-500 mt-1"><?php echo __('Set the full weight value for the system'); ?></p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"><?php echo __('Upload Logo'); ?></label>
                    <?php
                    // Display current logo
                    $imgSrc = null;
                    if (!class_exists('Setting')) {
                        if (file_exists(__DIR__ . '/../models/Setting.php')) {
                            require_once __DIR__ . '/../models/Setting.php';
                        }
                    }
                    if (class_exists('Setting')) {
                        $settingModel = new Setting();
                        $logo = $settingModel->getLogo();
                        if ($logo && !empty($logo['data'])) {
                            $imgSrc = 'data:' . ($logo['mime'] ?? 'image/png') . ';base64,' . base64_encode($logo['data']);
                        }
                    }
                    if ($imgSrc): ?>
                        <div class="flex items-center gap-4 mb-3">
                            <div class="text-sm font-semibold text-gray-700 bg-green-100 text-green-700 px-3 py-2 rounded"><?php echo __('Current Logo'); ?></div>
                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="Current Logo" class="max-w-[100px] max-h-[100px] rounded">
                        </div>
                    <?php else: ?>
                        <div class="text-sm text-gray-500 mb-3"><?php echo __('No logo uploaded yet.'); ?></div>
                    <?php endif; ?>
                    <input type="file" id="logo" name="logo" accept="image/*" class="w-full">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"><?php echo __('Upload Posters/Banners'); ?></label>
                    <div class="mb-3">
                        <label for="poster_name" class="block text-sm font-medium text-gray-700"><?php echo __('Poster Name'); ?></label>
                        <input type="text" id="poster_name" name="poster_name" placeholder="e.g. Promotion Banner" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <input type="file" id="poster" name="poster" accept="image/*" class="w-full">
                    <div id="poster-cropper-container" class="hidden mt-4">
                        <div class="text-sm text-gray-600 mb-2"><?php echo __('Crop the image:'); ?></div>
                        <img id="poster-cropper-image" src="" alt="Image to crop" class="max-w-full">
                        <div class="mt-2 flex gap-2">
                            <button type="button" id="poster-crop-btn" class="bg-blue-500 text-white px-4 py-2 rounded"><?php echo __('Crop & Save'); ?></button>
                            <button type="button" id="poster-cancel-crop-btn" class="bg-gray-500 text-white px-4 py-2 rounded"><?php echo __('Cancel'); ?></button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3"><?php echo __('Manage Posters'); ?></label>
                    <?php
                    if (class_exists('Setting')) {
                        $posters = $settingModel->getPosters();
                        if (!empty($posters)) {
                            echo '<div id="poster-list" class="space-y-4">';
                            foreach ($posters as $index => $poster) {
                                $posterSrc = 'data:' . ($poster['mime'] ?? 'image/png') . ';base64,' . base64_encode($poster['data']);
                                echo '<div class="poster-item flex items-center gap-4 p-4 border rounded-lg" data-id="' . $poster['id'] . '">';
                                echo '<div class="cursor-move text-gray-500">☰</div>';
                                echo '<img src="' . htmlspecialchars($posterSrc) . '" alt="Poster" class="w-16 h-16 rounded border">';
                                echo '<div class="flex-1">';
                                echo '<input type="text" value="' . htmlspecialchars($poster['name'] ?? '') . '" class="poster-name w-full px-2 py-1 border rounded" data-id="' . $poster['id'] . '" placeholder="Poster Name">';
                                echo '</div>';
                                echo '<button type="button" class="replace-poster bg-blue-500 text-white px-3 py-1 rounded" data-id="' . $poster['id'] . '">' . __('Replace') . '</button>';
                                echo '<button type="button" class="delete-poster bg-red-500 text-white px-3 py-1 rounded" data-id="' . $poster['id'] . '">' . __('Delete') . '</button>';
                                echo '</div>';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="text-sm text-gray-500">' . __('No posters uploaded yet.') . '</div>';
                        }
                    }
                    ?>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md"><?php echo __('Save Settings'); ?></button>
                    <button type="reset" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-md"><?php echo __('Reset'); ?></button>
                </div>
            </form>
        </div>

        <!-- Currency Tab -->
        <div id="currency-tab" class="tab-content <?php echo $activeTab !== 'currency' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-4">
                <input type="hidden" name="tab" value="currency">
                <div>
                    <label for="exchange_rate" class="block text-sm font-medium text-gray-700"><?php echo __('Exchange Rate (1 USD = X Riel)'); ?></label>
                    <?php
                    $currentRate = null;
                    if (!class_exists('Setting') && file_exists(__DIR__ . '/../models/Setting.php')) {
                        require_once __DIR__ . '/../models/Setting.php';
                    }
                    if (class_exists('Setting')) {
                        $m = new Setting();
                        $currentRate = $m->getValue('exchange_rate');
                    }
                    if (empty($currentRate)) $currentRate = ($_SESSION['exchange_rate'] ?? '4000');
                    ?>
                    <input type="number" id="exchange_rate" name="exchange_rate" value="<?php echo htmlspecialchars($currentRate); ?>" class="w-full px-3 py-2 border rounded-lg" min="1" step="1">
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md"><?php echo __('Save Settings'); ?></button>
                    <button type="reset" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-md"><?php echo __('Reset'); ?></button>
                </div>
            </form>
        </div>

        <!-- Booking Tab -->
        <div id="booking-tab" class="tab-content <?php echo $activeTab !== 'booking' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-4">
                <input type="hidden" name="tab" value="booking">
                <div>
                    <label class="block text-sm font-medium text-gray-700"><?php echo __('Booking Price Currency'); ?></label>
                    <?php
                    $bookingCurrency = null;
                    $exchangeRate = null;
                    if (class_exists('Setting')) {
                        $m = $m ?? new Setting();
                        $bookingCurrency = $m->getValue('table_booking_currency');
                        $exchangeRate = $m->getValue('exchange_rate') ?? 4000;
                    }
                    if (empty($bookingCurrency)) $bookingCurrency = 'usd';
                    ?>
                    <select name="booking_currency" class="w-full px-3 py-2 border rounded-lg">
                        <option value="usd" <?php echo $bookingCurrency === 'usd' ? 'selected' : ''; ?>>USD</option>
                        <option value="riel" <?php echo $bookingCurrency === 'riel' ? 'selected' : ''; ?>>Riel</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"><?php echo __('Select Price Type'); ?></label>
                    <select id="price_type_select" class="w-full px-3 py-2 border rounded-lg">
                        <option value="weekend"><?php echo __('Weekend'); ?></option>
                        <option value="holiday"><?php echo __('Holiday'); ?></option>
                    </select>
                </div>

                <div id="normal_price_div" class="hidden">
                    <label for="table_booking_price_normal_per_hour" class="block text-sm font-medium text-gray-700"><?php echo __('Normal Day Price per Hour'); ?></label>
                    <?php
                    $normalPricePerHour = null;
                    if (class_exists('Setting')) {
                        $m = $m ?? new Setting();
                        $normalPricePerHour = $m->getValue('table_booking_price_normal_per_hour');
                    }
                    if ($normalPricePerHour === null || $normalPricePerHour === '') $normalPricePerHour = '5.00';
                    if ($bookingCurrency === 'riel') {
                        $normalPricePerHour = $normalPricePerHour * $exchangeRate;
                    }
                    ?>
                    <input type="number" id="table_booking_price_normal_per_hour" name="table_booking_price_normal_per_hour" value="<?php echo htmlspecialchars($normalPricePerHour); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                </div>

                <div id="weekend_price_div">
                    <label for="table_booking_price_weekend_per_hour" class="block text-sm font-medium text-gray-700"><?php echo __('Weekend Price per Hour'); ?></label>
                    <?php
                    $weekendPricePerHour = null;
                    if (class_exists('Setting')) {
                        $m = $m ?? new Setting();
                        $weekendPricePerHour = $m->getValue('table_booking_price_weekend_per_hour');
                    }
                    if ($weekendPricePerHour === null || $weekendPricePerHour === '') $weekendPricePerHour = '6.00';
                    if ($bookingCurrency === 'riel') {
                        $weekendPricePerHour = $weekendPricePerHour * $exchangeRate;
                    }
                    ?>
                    <input type="number" id="table_booking_price_weekend_per_hour" name="table_booking_price_weekend_per_hour" value="<?php echo htmlspecialchars($weekendPricePerHour); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                </div>

                <div id="holiday_price_div" class="hidden">
                    <label for="table_booking_price_holiday_per_hour" class="block text-sm font-medium text-gray-700"><?php echo __('Holiday Price per Hour'); ?></label>
                    <?php
                    $holidayPricePerHour = null;
                    if (class_exists('Setting')) {
                        $m = $m ?? new Setting();
                        $holidayPricePerHour = $m->getValue('table_booking_price_holiday_per_hour');
                    }
                    if ($holidayPricePerHour === null || $holidayPricePerHour === '') $holidayPricePerHour = '8.00';
                    if ($bookingCurrency === 'riel') {
                        $holidayPricePerHour = $holidayPricePerHour * $exchangeRate;
                    }
                    ?>
                    <input type="number" id="table_booking_price_holiday_per_hour" name="table_booking_price_holiday_per_hour" value="<?php echo htmlspecialchars($holidayPricePerHour); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3"><?php echo __('Table Images'); ?></label>
                    <p class="text-sm text-gray-600 mb-4"><?php echo __('Set a default image URL for all tables, and configure names for each table.'); ?></p>
                    
                    <div class="mb-4">
                        <label for="default_table_image" class="block text-sm font-medium text-gray-700"><?php echo __('Default Image URL'); ?></label>
                        <input type="url" id="default_table_image" name="default_table_image" value="<?php echo htmlspecialchars($m->getValue('default_table_image') ?? 'https://i.ibb.co/ZRrTd8F2/image-2025-11-24-16-40-45.png'); ?>" placeholder="https://example.com/image.jpg" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    
                    <div id="table-images-list" class="space-y-4">
                        <?php
                        $tableConfigs = [];
                        for ($i = 1; $i <= 9; $i++) {
                            $name = $m->getValue('table_name_' . $i) ?? '';
                            $tableConfigs[] = ['number' => $i, 'name' => $name];
                        }
                        $jsonConfigs = json_encode($tableConfigs);
                        ?>
                        <script>var tableConfigs = <?php echo $jsonConfigs; ?>;</script>
                        <?php foreach ($tableConfigs as $config): ?>
                        <div class="table-config-item flex items-center gap-4 p-4 border rounded-lg">
                            <div class="w-16">
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Number'); ?></label>
                                <input type="number" value="<?php echo $config['number']; ?>" class="table-number w-full px-2 py-1 border rounded" readonly>
                            </div>
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Name'); ?></label>
                                <input type="text" value="<?php echo htmlspecialchars($config['name']); ?>" class="table-name w-full px-2 py-1 border rounded" placeholder="Table Name">
                            </div>
                            <button type="button" class="remove-table-config bg-red-500 text-white px-3 py-1 rounded mt-6" <?php echo $config['number'] <= 9 ? 'style="display:none;"' : ''; ?>>-</button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="add-table-config" class="mt-4 bg-blue-500 text-white px-4 py-2 rounded"><?php echo __('Add Table'); ?> (+)</button>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md"><?php echo __('Save Settings'); ?></button>
                    <button type="reset" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-md"><?php echo __('Reset'); ?></button>
                </div>
            </form>
        </div>

        <!-- Table Prices Tab -->
        <div id="table-prices-tab" class="tab-content <?php echo $activeTab !== 'table-prices' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-6">
                <input type="hidden" name="tab" value="table-prices">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3"><?php echo __('Table Price Currency'); ?></label>
                    <?php
                    $tableCurrency = $m->getValue('table_booking_currency') ?? 'usd';
                    $exchangeRate = $m->getValue('exchange_rate') ?? 4000;
                    ?>
                    <select name="table_booking_currency" class="w-full px-3 py-2 border rounded-lg">
                        <option value="usd" <?php echo $tableCurrency === 'usd' ? 'selected' : ''; ?>>USD</option>
                        <option value="riel" <?php echo $tableCurrency === 'riel' ? 'selected' : ''; ?>>Riel</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Small Tables -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-semibold mb-4"><?php echo __('Small Tables'); ?></h3>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Normal Day Price per Hour'); ?></label>
                                <?php
                                $smallNormal = $m->getValue('table_size_small_price_normal') ?? $m->getValue('table_size_small_price') ?? '3.00';
                                if ($tableCurrency === 'riel') {
                                    $smallNormal = $smallNormal * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_small_price_normal" value="<?php echo htmlspecialchars($smallNormal); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Weekend Price per Hour'); ?></label>
                                <?php
                                $smallWeekend = $m->getValue('table_size_small_price_weekend') ?? $m->getValue('table_size_small_price') ?? '4.00';
                                if ($tableCurrency === 'riel') {
                                    $smallWeekend = $smallWeekend * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_small_price_weekend" value="<?php echo htmlspecialchars($smallWeekend); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Holiday Price per Hour'); ?></label>
                                <?php
                                $smallHoliday = $m->getValue('table_size_small_price_holiday') ?? $m->getValue('table_size_small_price') ?? '5.00';
                                if ($tableCurrency === 'riel') {
                                    $smallHoliday = $smallHoliday * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_small_price_holiday" value="<?php echo htmlspecialchars($smallHoliday); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                        </div>
                    </div>

                    <!-- Front Middle Tables -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-semibold mb-4"><?php echo __('Front Middle Tables'); ?></h3>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Normal Day Price per Hour'); ?></label>
                                <?php
                                $frontNormal = $m->getValue('table_size_front_middle_price_normal') ?? $m->getValue('table_size_front_middle_price') ?? '4.00';
                                if ($tableCurrency === 'riel') {
                                    $frontNormal = $frontNormal * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_front_middle_price_normal" value="<?php echo htmlspecialchars($frontNormal); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Weekend Price per Hour'); ?></label>
                                <?php
                                $frontWeekend = $m->getValue('table_size_front_middle_price_weekend') ?? $m->getValue('table_size_front_middle_price') ?? '5.00';
                                if ($tableCurrency === 'riel') {
                                    $frontWeekend = $frontWeekend * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_front_middle_price_weekend" value="<?php echo htmlspecialchars($frontWeekend); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Holiday Price per Hour'); ?></label>
                                <?php
                                $frontHoliday = $m->getValue('table_size_front_middle_price_holiday') ?? $m->getValue('table_size_front_middle_price') ?? '6.00';
                                if ($tableCurrency === 'riel') {
                                    $frontHoliday = $frontHoliday * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_front_middle_price_holiday" value="<?php echo htmlspecialchars($frontHoliday); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                        </div>
                    </div>

                    <!-- Large Back Tables -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-semibold mb-4"><?php echo __('Large Back Tables'); ?></h3>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Normal Day Price per Hour'); ?></label>
                                <?php
                                $largeNormal = $m->getValue('table_size_large_back_price_normal') ?? $m->getValue('table_size_large_back_price') ?? '5.00';
                                if ($tableCurrency === 'riel') {
                                    $largeNormal = $largeNormal * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_large_back_price_normal" value="<?php echo htmlspecialchars($largeNormal); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Weekend Price per Hour'); ?></label>
                                <?php
                                $largeWeekend = $m->getValue('table_size_large_back_price_weekend') ?? $m->getValue('table_size_large_back_price') ?? '6.00';
                                if ($tableCurrency === 'riel') {
                                    $largeWeekend = $largeWeekend * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_large_back_price_weekend" value="<?php echo htmlspecialchars($largeWeekend); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700"><?php echo __('Holiday Price per Hour'); ?></label>
                                <?php
                                $largeHoliday = $m->getValue('table_size_large_back_price_holiday') ?? $m->getValue('table_size_large_back_price') ?? '7.00';
                                if ($tableCurrency === 'riel') {
                                    $largeHoliday = $largeHoliday * $exchangeRate;
                                }
                                ?>
                                <input type="number" name="table_size_large_back_price_holiday" value="<?php echo htmlspecialchars($largeHoliday); ?>" class="w-full px-3 py-2 border rounded-lg" min="0" step="0.01">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md"><?php echo __('Save Table Prices'); ?></button>
                    <button type="reset" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-md"><?php echo __('Reset'); ?></button>
                </div>
            </form>
        </div>

        <!-- Payment Tab -->
        <div id="payment-tab" class="tab-content <?php echo $activeTab !== 'payment' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" enctype="multipart/form-data" class="space-y-4" id="payment-form">
                <input type="hidden" name="tab" value="payment">
                <div>
                    <label class="block text-sm font-medium text-gray-700"><?php echo __('Upload QR Code for Payment'); ?></label>
                    <div class="mb-3">
                        <label for="qr_name" class="block text-sm font-medium text-gray-700"><?php echo __('QR Code Name'); ?></label>
                        <input type="text" id="qr_name" name="qr_name" placeholder="e.g. ABA Bank" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <input type="file" id="payment_qr" name="payment_qr" accept="image/*" class="w-full">
                    <div id="cropper-container" class="hidden mt-4">
                        <div class="text-sm text-gray-600 mb-2"><?php echo __('Crop the image:'); ?></div>
                        <img id="cropper-image" src="" alt="Image to crop" class="max-w-full">
                        <div class="mt-2 flex gap-2">
                            <button type="button" id="crop-btn" class="bg-blue-500 text-white px-4 py-2 rounded"><?php echo __('Crop & Save'); ?></button>
                            <button type="button" id="cancel-crop-btn" class="bg-gray-500 text-white px-4 py-2 rounded"><?php echo __('Cancel'); ?></button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3"><?php echo __('Manage QR Codes'); ?></label>
                    <?php
                    if (class_exists('Setting')) {
                        $qrs = $settingModel->getQRs();
                        if (!empty($qrs)) {
                            echo '<div id="qr-list" class="space-y-4">';
                            foreach ($qrs as $index => $qr) {
                                $qrSrc = 'data:' . ($qr['mime'] ?? 'image/png') . ';base64,' . base64_encode($qr['data']);
                                echo '<div class="qr-item flex items-center gap-4 p-4 border rounded-lg" data-id="' . $qr['id'] . '">';
                                echo '<div class="cursor-move text-gray-500">☰</div>';
                                echo '<img src="' . htmlspecialchars($qrSrc) . '" alt="QR Code" class="w-16 h-16 rounded border">';
                                echo '<div class="flex-1">';
                                echo '<input type="text" value="' . htmlspecialchars($qr['name'] ?? '') . '" class="qr-name w-full px-2 py-1 border rounded" data-id="' . $qr['id'] . '" placeholder="QR Name">';
                                echo '</div>';
                                echo '<button type="button" class="replace-qr bg-blue-500 text-white px-3 py-1 rounded" data-id="' . $qr['id'] . '">' . __('Replace') . '</button>';
                                echo '<button type="button" class="delete-qr bg-red-500 text-white px-3 py-1 rounded" data-id="' . $qr['id'] . '">' . __('Delete') . '</button>';
                                echo '</div>';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="text-sm text-gray-500">' . __('No QR codes uploaded yet.') . '</div>';
                        }
                    }
                    ?>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md"><?php echo __('Save Settings'); ?></button>
                    <button type="reset" class="bg-gray-200 text-gray-800 px-3 py-2 rounded-md"><?php echo __('Reset'); ?></button>
                </div>
            </form>
        </div>

        <!-- Shifts Tab -->
        <div id="shifts-tab" class="tab-content <?php echo $activeTab !== 'shifts' ? 'hidden' : ''; ?>">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold"><?php echo __('Sports Shifts Management'); ?></h2>
                <button type="button" id="add-shift-btn" class="inline-block bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700"><?php echo __('Add New Shift'); ?></button>
            </div>

            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Name'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Start Time'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('End Time'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Price per Hour'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Status'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Actions'); ?></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php
                    require_once __DIR__ . '/../models/SportsShift.php';
                    $shiftModel = new SportsShift();
                    $shifts = $shiftModel->getAll();
                    foreach ($shifts as $shift): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($shift['name']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($shift['start_time']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($shift['end_time']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php
                            $shiftPrice = $m->getValue('shift_price_' . $shift['id']);
                            if (empty($shiftPrice)) $shiftPrice = '0.00';
                            if ($bookingCurrency === 'riel') {
                                $shiftPrice = $shiftPrice * $exchangeRate;
                            }
                            echo '$' . number_format($shiftPrice, 2);
                            ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $shift['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $shift['is_active'] ? __('Active') : __('Inactive'); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <button type="button" class="edit-shift-btn text-indigo-600 hover:text-indigo-900 mr-3" data-id="<?php echo $shift['id']; ?>" data-name="<?php echo htmlspecialchars($shift['name']); ?>" data-start="<?php echo htmlspecialchars($shift['start_time']); ?>" data-end="<?php echo htmlspecialchars($shift['end_time']); ?>" data-price="<?php echo htmlspecialchars($shiftPrice); ?>"><?php echo __('Edit'); ?></button>
                            <form method="post" action="?action=toggle_shift&id=<?php echo $shift['id']; ?>" class="inline">
                                <button type="submit" class="text-yellow-600 hover:text-yellow-900 mr-3"><?php echo $shift['is_active'] ? __('Deactivate') : __('Activate'); ?></button>
                            </form>
                            <form method="post" action="?action=delete_shift&id=<?php echo $shift['id']; ?>" class="inline" onsubmit="return confirm('Delete this shift?');">
                                <button type="submit" class="text-red-600 hover:text-red-900"><?php echo __('Delete'); ?></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Add/Edit Shift Modal -->
            <div id="shift-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
                <div class="modal-content p-6 w-full max-w-sm">
                    <h3 id="modal-title" class="text-lg font-bold mb-4"><?php echo __('Add New Shift'); ?></h3>
                    <form id="shift-form" method="post" action="?action=save_shift">
                        <input type="hidden" name="shift_id" id="shift_id">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700"><?php echo __('Shift Name'); ?></label>
                            <input type="text" name="name" id="shift_name" required class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700"><?php echo __('Start Time'); ?></label>
                            <input type="time" name="start_time" id="shift_start" required class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700"><?php echo __('End Time'); ?></label>
                            <input type="time" name="end_time" id="shift_end" required class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700"><?php echo __('Price per Hour'); ?></label>
                            <input type="number" name="price_per_hour" id="shift_price" step="0.01" min="0" class="w-full px-3 py-2 border rounded-lg">
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="closeShiftModal()" class="bg-gray-200 text-gray-800 px-4 py-2 rounded"><?php echo __('Cancel'); ?></button>
                            <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded"><?php echo __('Save'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Users Tab -->
        <?php if ($_SESSION['user']['role'] === 'super_admin' || in_array('users', $_SESSION['user']['sidebar_permissions'] ?? [])): ?>
        <div id="users-tab" class="tab-content <?php echo $activeTab !== 'users' ? 'hidden' : ''; ?>">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold"><?php echo __('User Management'); ?></h2>
                <a href="?action=create_user" class="inline-block bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700"><?php echo __('Create New User'); ?></a>
            </div>

            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Username'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Role'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Status'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Created'); ?></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Actions'); ?></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['username']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($user['role']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $user['is_active'] ? __('Active') : __('Inactive'); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($user['created_at']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <a href="?action=edit_user&id=<?php echo $user['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mr-3"><?php echo __('Edit'); ?></a>
                            <form method="post" action="?action=toggle_user&id=<?php echo $user['id']; ?>" class="inline">
                                <button type="submit" class="text-yellow-600 hover:text-yellow-900 mr-3"><?php echo $user['is_active'] ? __('Deactivate') : __('Activate'); ?></button>
                            </form>
                            <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                            <form method="post" action="?action=delete_user&id=<?php echo $user['id']; ?>" class="inline" onsubmit="return confirm('Delete this user?');">
                                <button type="submit" class="text-red-600 hover:text-red-900"><?php echo __('Delete'); ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-3"><?php echo __('Help & Info'); ?></h2>
        <p class="text-sm text-gray-600">Use this page to set the public site name and admin contact email. Upload a small PNG or JPG logo to be displayed in the sidebar. Set the exchange rate for USD to Riel conversion. Set different prices for normal days, weekends, and holidays. Upload multiple QR codes for payment processing. Manage users including creating, editing, activating/deactivating, and deleting user accounts. Manage sports shifts by adding, editing, activating/deactivating, and deleting shifts with start and end times.</p>
    </div>
</div>

<script>
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('bg-blue-500', 'text-white');
                b.classList.add('bg-gray-200', 'text-black');
            });
            this.classList.remove('bg-gray-200', 'text-black');
            this.classList.add('bg-blue-500', 'text-white');
            document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
            document.getElementById(this.dataset.tab + '-tab').classList.remove('hidden');
        });
    });

    // Price type selector
    document.getElementById('price_type_select').addEventListener('change', function() {
        const selected = this.value;
        document.getElementById('normal_price_div').classList.add('hidden');
        document.getElementById('weekend_price_div').classList.add('hidden');
        document.getElementById('holiday_price_div').classList.add('hidden');
        document.getElementById(selected + '_price_div').classList.remove('hidden');
    });

    // Currency change for prices
    const exchangeRate = <?php echo json_encode($exchangeRate); ?>;
    let displayedCurrency = '<?php echo $bookingCurrency; ?>';
    document.querySelector('select[name="booking_currency"]').addEventListener('change', function() {
        const newCurrency = this.value;
        const priceInputs = document.querySelectorAll('#booking-tab input[type="number"]');
        priceInputs.forEach(input => {
            let value = parseFloat(input.value) || 0;
            if (displayedCurrency === 'usd' && newCurrency === 'riel') {
                value *= exchangeRate;
            } else if (displayedCurrency === 'riel' && newCurrency === 'usd') {
                value /= exchangeRate;
            }
            input.value = value.toFixed(2);
        });
        displayedCurrency = newCurrency;
    });
        $("#qr-list").sortable({
            handle: ".cursor-move",
            update: function(event, ui) {
                var order = [];
                $("#qr-list .qr-item").each(function(index) {
                    order.push({id: $(this).data("id"), order: index});
                });
                // Send order to server
                fetch("?action=update_qr_order", {
                    method: "POST",
                    headers: {"Content-Type": "application/json"},
                    body: JSON.stringify({order: order})
                }).then(response => response.json()).then(data => {
                    if (!data.success) {
                        console.error("Failed to update order:", data.error);
                        alert("Failed to save order: " + (data.error || "Unknown error"));
                        // Revert sort
                        $("#qr-list").sortable("cancel");
                    }
                }).catch(error => {
                    console.error("Error updating order:", error);
                    alert("Error saving order");
                    $("#qr-list").sortable("cancel");
                });
            }
        });

        // Update name on change
        $(document).on("blur", ".qr-name", function() {
            var id = $(this).data("id");
            var name = $(this).val();
            fetch("?action=update_qr", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({id: id, name: name})
            }).then(response => response.json()).then(data => {
                if (!data.success) {
                    console.error("Failed to update name:", data.error);
                    alert("Failed to save name: " + (data.error || "Unknown error"));
                }
            }).catch(error => {
                console.error("Error updating name:", error);
                alert("Error saving name");
            });
        });

        // Delete QR
        $(document).on("click", ".delete-qr", function() {
            if (confirm("Delete this QR code?")) {
                var id = $(this).data("id");
                fetch("?action=delete_qr", {
                    method: "POST",
                    headers: {"Content-Type": "application/json"},
                    body: JSON.stringify({id: id})
                }).then(response => response.json()).then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert("Failed to delete: " + (data.error || "Unknown error"));
                    }
                }).catch(error => {
                    console.error("Error deleting:", error);
                    alert("Error deleting QR");
                });
            }
        });

        // Replace QR
        $(document).on("click", ".replace-qr", function() {
            var id = $(this).data("id");
            var input = document.createElement("input");
            input.type = "file";
            input.accept = "image/*";
            input.onchange = function(e) {
                var file = e.target.files[0];
                if (file) {
                    var reader = new FileReader();
                    reader.onload = function(event) {
                        // For simplicity, no cropping for replace, just update
                        fetch("?action=replace_qr", {
                            method: "POST",
                            headers: {"Content-Type": "application/json"},
                            body: JSON.stringify({id: id, data: event.target.result, filename: file.name, mime: file.type})
                        }).then(response => response.json()).then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert("Failed to replace: " + (data.error || "Unknown error"));
                            }
                        }).catch(error => {
                            console.error("Error replacing:", error);
                            alert("Error replacing QR");
                        });
                    };
                    reader.readAsDataURL(file);
                }
            };
            input.click();
        });

        // Poster management
        $("#poster-list").sortable({
            handle: ".cursor-move",
            update: function(event, ui) {
                var order = [];
                $("#poster-list .poster-item").each(function(index) {
                    order.push({id: $(this).data("id"), order: index});
                });
                // Send order to server
                fetch("?action=update_poster_order", {
                    method: "POST",
                    headers: {"Content-Type": "application/json"},
                    body: JSON.stringify({order: order})
                }).then(response => response.json()).then(data => {
                    if (!data.success) {
                        console.error("Failed to update poster order:", data.error);
                        alert("Failed to save poster order: " + (data.error || "Unknown error"));
                        // Revert sort
                        $("#poster-list").sortable("cancel");
                    }
                }).catch(error => {
                    console.error("Error updating poster order:", error);
                    alert("Error saving poster order");
                    $("#poster-list").sortable("cancel");
                });
            }
        });

        // Update poster name on change
        $(document).on("blur", ".poster-name", function() {
            var id = $(this).data("id");
            var name = $(this).val();
            fetch("?action=update_poster", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({id: id, name: name})
            }).then(response => response.json()).then(data => {
                if (!data.success) {
                    console.error("Failed to update poster name:", data.error);
                    alert("Failed to save poster name: " + (data.error || "Unknown error"));
                }
            }).catch(error => {
                console.error("Error updating poster name:", error);
                alert("Error saving poster name");
            });
        });

        // Delete Poster
        $(document).on("click", ".delete-poster", function() {
            if (confirm("Delete this poster?")) {
                var id = $(this).data("id");
                fetch("?action=delete_poster", {
                    method: "POST",
                    headers: {"Content-Type": "application/json"},
                    body: JSON.stringify({id: id})
                }).then(response => response.json()).then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert("Failed to delete poster: " + (data.error || "Unknown error"));
                    }
                }).catch(error => {
                    console.error("Error deleting poster:", error);
                    alert("Error deleting poster");
                });
            }
        });

        // Replace Poster
        $(document).on("click", ".replace-poster", function() {
            var id = $(this).data("id");
            var input = document.createElement("input");
            input.type = "file";
            input.accept = "image/*";
            input.onchange = function(e) {
                var file = e.target.files[0];
                if (file) {
                    var reader = new FileReader();
                    reader.onload = function(event) {
                        // For simplicity, no cropping for replace, just update
                        fetch("?action=replace_poster", {
                            method: "POST",
                            headers: {"Content-Type": "application/json"},
                            body: JSON.stringify({id: id, data: event.target.result, filename: file.name, mime: file.type})
                        }).then(response => response.json()).then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert("Failed to replace poster: " + (data.error || "Unknown error"));
                            }
                        }).catch(error => {
                            console.error("Error replacing poster:", error);
                            alert("Error replacing poster");
                        });
                    };
                    reader.readAsDataURL(file);
                }
            };
            input.click();
        });

        // Shifts modal
        document.getElementById('add-shift-btn').addEventListener('click', function() {
            document.getElementById('modal-title').textContent = '<?php echo addslashes(__('Add New Shift')); ?>';
            document.getElementById('shift_id').value = '';
            document.getElementById('shift_name').value = '';
            document.getElementById('shift_start').value = '';
            document.getElementById('shift_end').value = '';
            document.getElementById('shift_price').value = '';
            document.getElementById('shift-modal').classList.remove('hidden');
        });

        document.querySelectorAll('.edit-shift-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('modal-title').textContent = '<?php echo addslashes(__('Edit Shift')); ?>';
                document.getElementById('shift_id').value = this.dataset.id;
                document.getElementById('shift_name').value = this.dataset.name;
                document.getElementById('shift_start').value = this.dataset.start;
                document.getElementById('shift_end').value = this.dataset.end;
                document.getElementById('shift_price').value = this.dataset.price;
                document.getElementById('shift-modal').classList.remove('hidden');
            });
        });

        function closeShiftModal() {
            document.getElementById('shift-modal').classList.add('hidden');
        }

        // Table configs
        document.getElementById('add-table-config').addEventListener('click', function() {
            const list = document.getElementById('table-images-list');
            const items = list.querySelectorAll('.table-config-item');
            const nextNumber = items.length + 1;
            
            const newItem = document.createElement('div');
            newItem.className = 'table-config-item flex items-center gap-4 p-4 border rounded-lg';
            newItem.innerHTML = `
                <div class="w-16">
                    <label class="block text-sm font-medium text-gray-700"><?php echo addslashes(__('Number')); ?></label>
                    <input type="number" value="${nextNumber}" class="table-number w-full px-2 py-1 border rounded" readonly>
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700"><?php echo addslashes(__('Name')); ?></label>
                    <input type="text" class="table-name w-full px-2 py-1 border rounded" placeholder="Table Name">
                </div>
                <button type="button" class="remove-table-config bg-red-500 text-white px-3 py-1 rounded mt-6">-</button>
            `;
            list.appendChild(newItem);
        });

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-table-config')) {
                const item = e.target.closest('.table-config-item');
                const number = parseInt(item.querySelector('.table-number').value);
                if (number > 9) {
                    item.remove();
                    // Renumber remaining items
                    const items = document.querySelectorAll('.table-config-item');
                    items.forEach((item, index) => {
                        item.querySelector('.table-number').value = index + 1;
                    });
                }
            }
        });

        // Before form submit, collect table configs
        document.querySelector('#booking-tab form').addEventListener('submit', function(e) {
            const items = document.querySelectorAll('.table-config-item');
            items.forEach((item, index) => {
                const number = index + 1;
                const name = item.querySelector('.table-name').value;
                
                // Create hidden inputs for name
                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = 'table_name_' + number;
                nameInput.value = name;
                this.appendChild(nameInput);
            });
        });

</script>

<?php include __DIR__ . '/footer.php'; ?>