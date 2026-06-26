<?php include __DIR__ . '/header.php'; ?>

<?php
// Load settings from DB into session
if (class_exists('Setting')) {
    $settingModel = new Setting();
    $_SESSION['site_name'] = $settingModel->getValue('site_name') ?: 'Sport Management Dashboard';
    $_SESSION['admin_email'] = $settingModel->getValue('admin_email') ?: 'admin@example.com';
    $_SESSION['language'] = $settingModel->getValue('language') ?: 'km';
}
?>

<style>
/* Modern Premium Design System */
:root {
    --primary: #6366f1;
    --primary-hover: #4f46e5;
    --secondary: #94a3b8;
    --success: #10b981;
    --danger: #ef4444;
    --warning: #f59e0b;
    --bg-main: #f8fafc;
    --card-bg: rgba(255, 255, 255, 0.8);
    --glass-border: rgba(255, 255, 255, 0.4);
    --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    --shadow-lg: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
    --radius-lg: 1rem;
    --radius-xl: 1.5rem;
}

/* Glassmorphism Classes */
.glass-card {
    background: var(--card-bg);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid var(--glass-border);
    box-shadow: var(--shadow-lg);
    border-radius: var(--radius-lg);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.glass-card:hover {
    box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.15);
    transform: translateY(-2px);
}

/* Page Header Enhancement */
.settings-header {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    padding: 2.5rem 2rem;
    border-radius: var(--radius-xl);
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
    color: white;
}

.settings-header::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -10%;
    width: 300px;
    height: 300px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    filter: blur(40px);
}

.settings-header h1 {
    font-size: 2.25rem;
    font-weight: 800;
    letter-spacing: -0.025em;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Premium Navigation Tabs */
#settings-tabs {
    display: flex;
    overflow-x: auto;
    padding: 0.5rem;
    background: rgba(241, 245, 249, 0.5);
    border-radius: 9999px;
    gap: 0.5rem;
    margin-bottom: 2rem;
    scrollbar-width: none;
    -ms-overflow-style: none;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
}

#settings-tabs::-webkit-scrollbar {
    display: none;
}

.tab-btn {
    padding: 0.75rem 1.5rem;
    border-radius: 9999px;
    font-weight: 600;
    font-size: 0.95rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    white-space: nowrap;
    border: 2px solid transparent;
}

.tab-btn.active {
    background: white;
    color: var(--primary);
    box-shadow: var(--shadow);
    transform: scale(1.05);
}

.tab-btn:not(.active):hover {
    background: rgba(255, 255, 255, 0.8);
    color: var(--primary);
    transform: translateY(-1px);
}

/* Form Styling */
.form-label {
    font-weight: 600;
    color: #334155;
    margin-bottom: 0.5rem;
    display: block;
    font-size: 0.875rem;
}

.form-input, .form-select, .form-textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    border-radius: 0.75rem;
    border: 2px solid #e2e8f0;
    background: white;
    transition: all 0.2s ease;
    outline: none;
}

.form-input:focus, .form-select:focus, .form-textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
    transform: translateY(-1px);
}

/* Custom List Items */
.settings-item {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 1rem;
    padding: 1.25rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.settings-item:hover {
    background: white;
    border-color: var(--primary);
    box-shadow: var(--shadow);
    transform: translateX(4px);
}

/* Buttons */
.btn-action {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 0.75rem;
    font-weight: 600;
    transition: all 0.2s ease;
    cursor: pointer;
}

.btn-primary-gradient {
    background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
    color: white;
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
}

.btn-primary-gradient:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(79, 70, 229, 0.4);
}

.btn-secondary-light {
    background: #f1f5f9;
    color: #475569;
}

.btn-secondary-light:hover {
    background: #e2e8f0;
    color: #1e293b;
}

/* Mobile Optimizations */
@media (max-width: 768px) {
    .settings-header {
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .settings-header h1 {
        font-size: 1.5rem;
    }
    
    .tab-btn {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    .glass-card {
        padding: 1rem;
    }
}

/* Animations */
@keyframes fadeInSlide {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.tab-content:not(.hidden) {
    animation: fadeInSlide 0.4s ease forwards;
}
</style><div class="settings-header flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div>
        <h1 class="flex items-center gap-3">
            <i class="fas fa-cog animate-spin-slow"></i>
            <?php echo __('System Settings'); ?>
        </h1>
        <p class="text-indigo-100 mt-2 font-medium opacity-90">Manage your system preferences and configuration</p>
    </div>
    <a href="?action=dashboard" class="btn-action bg-white/20 hover:bg-white/30 text-white backdrop-blur-md border border-white/30">
        <i class="fas fa-arrow-left"></i>
        <?php echo __('Back to Dashboard'); ?>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6 settings-grid">
    <div class="lg:col-span-3 glass-card p-4 md:p-8 settings-card">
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
                if (isset($_SESSION['table_prices_saved'])) {
                    echo '<div class="text-sm text-gray-600 mb-2">Table prices saved to DB.</div>';
                    unset($_SESSION['table_prices_saved']);
                }
            }
        ?>
        <?php endif; ?>

        <!-- Premium Navigation Tabs -->
        <div class="mb-10">
            <nav id="settings-tabs">
                <?php $activeTab = $_GET['tab'] ?? 'general'; ?>
                <button class="tab-btn <?php echo $activeTab === 'general' ? 'active' : ''; ?>" data-tab="general">
                    <i class="fas fa-sliders-h"></i>
                    <?php echo __('General'); ?>
                </button>
                <button class="tab-btn <?php echo $activeTab === 'currency' ? 'active' : ''; ?>" data-tab="currency">
                    <i class="fas fa-coins"></i>
                    <?php echo __('Currency'); ?>
                </button>
                <button class="tab-btn <?php echo $activeTab === 'booking' ? 'active' : ''; ?>" data-tab="booking">
                    <i class="fas fa-calendar-check"></i>
                    <?php echo __('Booking'); ?>
                </button>
                <button class="tab-btn <?php echo $activeTab === 'payment' ? 'active' : ''; ?>" data-tab="payment">
                    <i class="fas fa-wallet"></i>
                    <?php echo __('Payment'); ?>
                </button>
                <button class="tab-btn <?php echo $activeTab === 'shifts' ? 'active' : ''; ?>" data-tab="shifts">
                    <i class="fas fa-business-time"></i>
                    <?php echo __('Shifts'); ?>
                </button>
                <button class="tab-btn <?php echo $activeTab === 'table_prices' ? 'active' : ''; ?>" data-tab="table_prices">
                    <i class="fas fa-tags"></i>
                    <?php echo __('Table Prices'); ?>
                </button>
                <?php if ($_SESSION['user']['role'] === 'super_admin' || in_array('users', $_SESSION['user']['sidebar_permissions'] ?? [])): ?>
                <button class="tab-btn <?php echo $activeTab === 'users' ? 'active' : ''; ?>" data-tab="users">
                    <i class="fas fa-user-shield"></i>
                    <?php echo __('Users'); ?>
                </button>
                <?php endif; ?>
                <button class="tab-btn <?php echo $activeTab === 'telegram' ? 'active' : ''; ?>" data-tab="telegram">
                    <i class="fab fa-telegram-plane"></i>
                    <?php echo __('Telegram'); ?>
                </button>
            </nav>
        </div>

        <!-- General Tab -->
        <div id="general-tab" class="tab-content <?php echo $activeTab !== 'general' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="tab" value="general">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="site_name" class="form-label"><?php echo __('Site Name'); ?></label>
                        <input type="text" id="site_name" name="site_name" value="<?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management Dashboard'); ?>" class="form-input" placeholder="Enter site name">
                    </div>

                    <div>
                        <label for="admin_email" class="form-label"><?php echo __('Admin Email'); ?></label>
                        <input type="email" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'admin@example.com'); ?>" class="form-input" placeholder="admin@example.com">
                    </div>
                </div>

                <div>
                    <label for="language" class="form-label"><?php echo __('Language'); ?></label>
                    <select id="language" name="language" class="form-select">
                        <option value="en" <?php echo ($_SESSION['language'] ?? 'km') === 'en' ? 'selected' : ''; ?>>English (Universal)</option>
                        <option value="km" <?php echo ($_SESSION['language'] ?? 'km') === 'km' ? 'selected' : ''; ?>>Khmer (ខ្មែរ)</option>
                    </select>
                </div>

                <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200">
                    <label class="form-label mb-4"><?php echo __('Upload Logo'); ?></label>
                    <?php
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
                        <div class="flex items-center gap-6 mb-6 p-4 bg-white rounded-xl shadow-sm border border-slate-100">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-400"><?php echo __('Current Logo'); ?></div>
                            <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="Current Logo" class="h-16 w-auto object-contain rounded-lg">
                        </div>
                    <?php else: ?>
                        <div class="text-sm text-slate-500 mb-6 italic"><?php echo __('No logo uploaded yet.'); ?></div>
                    <?php endif; ?>
                    <div class="relative group">
                        <input type="file" id="logo" name="logo" accept="image/*" class="form-input py-4 border-dashed border-2 hover:border-primary transition-colors">
                        <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400 group-hover:text-primary transition-colors">
                            <i class="fas fa-cloud-upload-alt text-xl"></i>
                        </div>
                    </div>
                </div>

                <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200">
                    <label class="form-label mb-4"><?php echo __('Upload Posters/Banners'); ?></label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="poster_name" class="text-xs font-bold text-slate-500 mb-2 block uppercase"><?php echo __('Poster Name'); ?></label>
                            <input type="text" id="poster_name" name="poster_name" placeholder="e.g. Promotion Banner" class="form-input">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-500 mb-2 block uppercase"><?php echo __('Select Image'); ?></label>
                            <input type="file" id="poster" name="poster" accept="image/*" class="form-input">
                        </div>
                    </div>
                    
                    <div id="poster-cropper-container" class="hidden mt-6 p-4 bg-white rounded-xl border border-slate-200">
                        <div class="text-xs font-bold text-slate-500 mb-4 uppercase"><?php echo __('Crop the image:'); ?></div>
                        <div class="max-h-[400px] overflow-hidden rounded-lg mb-4">
                            <img id="poster-cropper-image" src="" alt="Image to crop" class="max-w-full">
                        </div>
                        <div class="flex gap-3">
                            <button type="button" id="poster-crop-btn" class="btn-action btn-primary-gradient"><?php echo __('Crop & Save'); ?></button>
                            <button type="button" id="poster-cancel-crop-btn" class="btn-action bg-slate-100 text-slate-700"><?php echo __('Cancel'); ?></button>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <label class="form-label"><?php echo __('Manage Posters'); ?></label>
                    <?php
                    if (class_exists('Setting')) {
                        $posters = $settingModel->getPosters();
                        if (!empty($posters)) {
                            echo '<div id="poster-list" class="grid grid-cols-1 gap-4">';
                            foreach ($posters as $index => $poster) {
                                $posterSrc = 'data:' . ($poster['mime'] ?? 'image/png') . ';base64,' . base64_encode($poster['data']);
                                echo '<div class="poster-item settings-item group" data-id="' . $poster['id'] . '">';
                                echo '<div class="cursor-move text-slate-300 group-hover:text-primary transition-colors"><i class="fas fa-grip-vertical"></i></div>';
                                echo '<img src="' . htmlspecialchars($posterSrc) . '" alt="Poster" class="w-16 h-16 object-cover rounded-xl shadow-sm border border-slate-200">';
                                echo '<div class="flex-1">';
                                echo '<input type="text" value="' . htmlspecialchars($poster['name'] ?? '') . '" class="poster-name w-full bg-transparent font-semibold border-none focus:ring-0 p-0" data-id="' . $poster['id'] . '" placeholder="Poster Name">';
                                echo '</div>';
                                echo '<div class="flex gap-2">';
                                echo '<button type="button" class="replace-poster p-2 text-indigo-500 hover:bg-indigo-50 rounded-lg transition-colors" data-id="' . $poster['id'] . '" title="' . __('Replace') . '"><i class="fas fa-sync-alt"></i></button>';
                                echo '<button type="button" class="delete-poster p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors" data-id="' . $poster['id'] . '" title="' . __('Delete') . '"><i class="fas fa-trash-alt"></i></button>';
                                echo '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="text-sm text-slate-500 italic p-4 bg-slate-50 rounded-xl border border-dashed border-slate-300">' . __('No posters uploaded yet.') . '</div>';
                        }
                    }
                    ?>
                </div>

                <div class="flex items-center gap-4 pt-6 border-t border-slate-100">
                    <button type="submit" class="btn-action btn-primary-gradient px-8">
                        <i class="fas fa-check-circle"></i>
                        <?php echo __('Save Settings'); ?>
                    </button>
                    <button type="reset" class="btn-action btn-secondary-light">
                        <i class="fas fa-undo"></i>
                        <?php echo __('Reset'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Currency Tab -->
        <div id="currency-tab" class="tab-content <?php echo $activeTab !== 'currency' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-6">
                <input type="hidden" name="tab" value="currency">
                <div class="p-8 bg-indigo-50/50 rounded-3xl border border-indigo-100">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-12 h-12 bg-indigo-600 text-white rounded-2xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-exchange-alt text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-indigo-900"><?php echo __('Exchange Rate Configuration'); ?></h3>
                            <p class="text-indigo-600 text-sm opacity-80">Define the global conversion rate for USD to Riel</p>
                        </div>
                    </div>

                    <div>
                        <label for="exchange_rate" class="form-label text-indigo-900"><?php echo __('Exchange Rate (1 USD = X Riel)'); ?></label>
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
                        <div class="relative">
                            <input type="number" id="exchange_rate" name="exchange_rate" value="<?php echo htmlspecialchars($currentRate); ?>" class="form-input text-2xl font-bold py-4 pr-16" min="1" step="1">
                            <div class="absolute right-4 top-1/2 -translate-y-1/2 font-bold text-indigo-400">RIEL</div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-6">
                    <button type="submit" class="btn-action btn-primary-gradient px-8">
                        <i class="fas fa-save"></i>
                        <?php echo __('Save Settings'); ?>
                    </button>
                    <button type="reset" class="btn-action btn-secondary-light">
                        <i class="fas fa-undo"></i>
                        <?php echo __('Reset'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Booking Tab -->
        <div id="booking-tab" class="tab-content <?php echo $activeTab !== 'booking' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-8">
                <input type="hidden" name="tab" value="booking">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="space-y-6">
                        <div>
                            <label class="form-label"><?php echo __('Booking Price Currency'); ?></label>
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
                            <select name="booking_currency" class="form-select">
                                <option value="usd" <?php echo $bookingCurrency === 'usd' ? 'selected' : ''; ?>>USD ($)</option>
                                <option value="riel" <?php echo $bookingCurrency === 'riel' ? 'selected' : ''; ?>>Riel (៛)</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label"><?php echo __('Select Price Type to View'); ?></label>
                            <select id="price_type_select" class="form-select">
                                <option value="normal"><?php echo __('Normal Day'); ?></option>
                                <option value="weekend"><?php echo __('Weekend'); ?></option>
                                <option value="holiday"><?php echo __('Holiday'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200 flex flex-col justify-center">
                        <div id="normal_price_div" class="space-y-2">
                            <label for="table_booking_price_normal_per_hour" class="form-label text-slate-500 uppercase tracking-wider text-xs"><?php echo __('Normal Day Price per Hour'); ?></label>
                            <?php
                            $normalPricePerHour = null;
                            if (class_exists('Setting')) {
                                $m = $m ?? new Setting();
                                $normalPricePerHour = $m->getValue('table_booking_price_normal_per_hour');
                            }
                            if (empty($normalPricePerHour)) $normalPricePerHour = '5.00';
                            if ($bookingCurrency === 'riel') {
                                $normalPricePerHour = $normalPricePerHour * $exchangeRate;
                            }
                            ?>
                            <div class="relative">
                                <input type="number" id="table_booking_price_normal_per_hour" name="table_booking_price_normal_per_hour" value="<?php echo htmlspecialchars($normalPricePerHour); ?>" class="form-input text-2xl font-bold py-4" min="0" step="0.01">
                            </div>
                        </div>

                        <div id="weekend_price_div" class="hidden space-y-2">
                            <label for="table_booking_price_weekend_per_hour" class="form-label text-slate-500 uppercase tracking-wider text-xs"><?php echo __('Weekend Price per Hour'); ?></label>
                            <?php
                            $weekendPricePerHour = null;
                            if (class_exists('Setting')) {
                                $m = $m ?? new Setting();
                                $weekendPricePerHour = $m->getValue('table_booking_price_weekend_per_hour');
                            }
                            if (empty($weekendPricePerHour)) $weekendPricePerHour = '6.00';
                            if ($bookingCurrency === 'riel') {
                                $weekendPricePerHour = $weekendPricePerHour * $exchangeRate;
                            }
                            ?>
                            <div class="relative">
                                <input type="number" id="table_booking_price_weekend_per_hour" name="table_booking_price_weekend_per_hour" value="<?php echo htmlspecialchars($weekendPricePerHour); ?>" class="form-input text-2xl font-bold py-4" min="0" step="0.01">
                            </div>
                        </div>

                        <div id="holiday_price_div" class="hidden space-y-2">
                            <label for="table_booking_price_holiday_per_hour" class="form-label text-slate-500 uppercase tracking-wider text-xs"><?php echo __('Holiday Price per Hour'); ?></label>
                            <?php
                            $holidayPricePerHour = null;
                            if (class_exists('Setting')) {
                                $m = $m ?? new Setting();
                                $holidayPricePerHour = $m->getValue('table_booking_price_holiday_per_hour');
                            }
                            if (empty($holidayPricePerHour)) $holidayPricePerHour = '8.00';
                            if ($bookingCurrency === 'riel') {
                                $holidayPricePerHour = $holidayPricePerHour * $exchangeRate;
                            }
                            ?>
                            <div class="relative">
                                <input type="number" id="table_booking_price_holiday_per_hour" name="table_booking_price_holiday_per_hour" value="<?php echo htmlspecialchars($holidayPricePerHour); ?>" class="form-input text-2xl font-bold py-4" min="0" step="0.01">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-8 rounded-3xl border border-slate-100 shadow-sm">
                    <div class="flex items-center justify-between mb-8">
                        <div>
                            <h3 class="text-xl font-bold text-slate-800"><?php echo __('Table Gallery & Names'); ?></h3>
                            <p class="text-slate-500 text-sm mt-1">Configure appearance and labels for each sport table</p>
                        </div>
                    </div>
                    
                    <div class="mb-8 p-4 bg-indigo-50 border border-indigo-100 rounded-2xl flex items-center gap-4">
                        <div class="bg-indigo-600 text-white w-10 h-10 rounded-xl flex items-center justify-center shadow-md">
                            <i class="fas fa-image"></i>
                        </div>
                        <div class="flex-1">
                            <label for="default_table_image" class="text-xs font-bold text-indigo-900 uppercase tracking-wider mb-1 block"><?php echo __('Default Image URL'); ?></label>
                            <input type="url" id="default_table_image" name="default_table_image" value="<?php echo htmlspecialchars($m->getValue('default_table_image') ?? 'https://i.ibb.co/ZRrTd8F2/image-2025-11-24-16-40-45.png'); ?>" placeholder="https://example.com/image.jpg" class="form-input bg-white border-transparent focus:border-indigo-300">
                        </div>
                    </div>
                    
                    <div id="table-images-list" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php
                        $tableConfigs = [];
                        for ($i = 1; $i <= 20; $i++) {
                            $name = $m->getValue('table_name_' . $i) ?? '';
                            if (!empty($name) || $i <= 9) { // Show first 9 always, others only if they have names
                                $tableConfigs[] = ['number' => $i, 'name' => $name];
                            }
                        }
                        $jsonConfigs = json_encode($tableConfigs);
                        ?>
                        <script>var tableConfigs = <?php echo $jsonConfigs; ?>;</script>
                        <?php foreach ($tableConfigs as $config): ?>
                        <div class="table-config-item settings-item group" data-number="<?php echo $config['number']; ?>">
                            <div class="cursor-move text-slate-300 group-hover:text-primary transition-colors"><i class="fas fa-grip-vertical"></i></div>
                            <div class="w-14">
                                <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">ID</div>
                                <input type="number" value="<?php echo $config['number']; ?>" class="table-number w-full bg-slate-100 font-bold border-none rounded-lg text-center p-1" readonly>
                            </div>
                            <div class="flex-1">
                                <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">Friendly Name</div>
                                <input type="text" value="<?php echo htmlspecialchars($config['name']); ?>" class="table-name w-full bg-transparent font-semibold border-none focus:ring-0 p-0" data-number="<?php echo $config['number']; ?>" placeholder="Table Name">
                            </div>
                            <div class="flex flex-col items-end gap-2">
                                <?php
                                $tableNumber = $config['number'];
                                $smallNumbers = explode(',', $m->getValue('table_type_small_numbers') ?? '1,2,3,4,5,6,7,8,9,10');
                                $bigBackNumbers = explode(',', $m->getValue('table_type_big_back_numbers') ?? '11,12,13,14,15');
                                $bigFrontNumbers = explode(',', $m->getValue('table_type_big_front_numbers') ?? '16,17,18,19,20');
                                
                                if (in_array($tableNumber, $smallNumbers)) {
                                    echo '<span class="text-[10px] font-bold bg-blue-100 text-blue-600 px-2 py-0.5 rounded-full">តូច (Small)</span>';
                                } elseif (in_array($tableNumber, $bigBackNumbers)) {
                                    echo '<span class="text-[10px] font-bold bg-emerald-100 text-emerald-600 px-2 py-0.5 rounded-full">ធំក្រោយ (Big B)</span>';
                                } elseif (in_array($tableNumber, $bigFrontNumbers)) {
                                    echo '<span class="text-[10px] font-bold bg-purple-100 text-purple-600 px-2 py-0.5 rounded-full">ធំមុខ (Big F)</span>';
                                } else {
                                    echo '<span class="text-[10px] font-bold bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full">Unknown</span>';
                                }
                                ?>
                                <button type="button" class="remove-table-config text-red-400 hover:text-red-600 transition-colors" <?php echo $config['number'] <= 9 ? 'style="display:none;"' : ''; ?>>
                                    <i class="fas fa-minus-circle"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="flex flex-wrap gap-3 mt-8">
                        <button type="button" id="sort-tables-by-type" class="btn-action bg-emerald-50 text-emerald-600 hover:bg-emerald-100">
                            <i class="fas fa-sort-amount-down"></i>
                            <?php echo __('Sort by Type'); ?>
                        </button>
                        <button type="button" id="add-table-config" class="btn-action bg-blue-50 text-blue-600 hover:bg-blue-100">
                            <i class="fas fa-plus-circle"></i>
                            <?php echo __('Add Table'); ?>
                        </button>
                    </div>
                </div>

                <div class="bg-indigo-900 text-white p-8 rounded-3xl shadow-xl">
                    <h3 class="text-xl font-bold mb-6 flex items-center gap-3">
                        <i class="fas fa-layer-group"></i>
                        <?php echo __('Table Type Mappings'); ?>
                    </h3>
                    <p class="text-indigo-200 text-sm mb-8 opacity-80"><?php echo __('Map table numbers to their respective categories using comma-separated values.'); ?></p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="space-y-2">
                            <label for="table_type_small_numbers" class="text-xs font-bold uppercase tracking-wider text-indigo-300"><?php echo __('Small Tables'); ?></label>
                            <input type="text" id="table_type_small_numbers" name="table_type_small_numbers" value="<?php echo htmlspecialchars($m->getValue('table_type_small_numbers') ?? '1,2,3,4,5,6,7,8,9,10'); ?>" class="w-full bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-white placeholder-white/30 focus:bg-white/20 focus:outline-none transition-all">
                        </div>
                        <div class="space-y-2">
                            <label for="table_type_big_back_numbers" class="text-xs font-bold uppercase tracking-wider text-indigo-300"><?php echo __('Big Tables Back'); ?></label>
                            <input type="text" id="table_type_big_back_numbers" name="table_type_big_back_numbers" value="<?php echo htmlspecialchars($m->getValue('table_type_big_back_numbers') ?? '11,12,13,14,15'); ?>" class="w-full bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-white placeholder-white/30 focus:bg-white/20 focus:outline-none transition-all">
                        </div>
                        <div class="space-y-2">
                            <label for="table_type_big_front_numbers" class="text-xs font-bold uppercase tracking-wider text-indigo-300"><?php echo __('Big Tables Front'); ?></label>
                            <input type="text" id="table_type_big_front_numbers" name="table_type_big_front_numbers" value="<?php echo htmlspecialchars($m->getValue('table_type_big_front_numbers') ?? '16,17,18,19,20'); ?>" class="w-full bg-white/10 border border-white/20 rounded-xl px-4 py-3 text-white placeholder-white/30 focus:bg-white/20 focus:outline-none transition-all">
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-8">
                    <button type="submit" class="btn-action btn-primary-gradient px-8">
                        <i class="fas fa-save"></i>
                        <?php echo __('Save Settings'); ?>
                    </button>
                    <button type="reset" class="btn-action btn-secondary-light">
                        <i class="fas fa-undo"></i>
                        <?php echo __('Reset'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Payment Tab -->
        <div id="payment-tab" class="tab-content <?php echo $activeTab !== 'payment' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" enctype="multipart/form-data" class="space-y-8" id="payment-form">
                <input type="hidden" name="tab" value="payment">
                
                <div class="p-8 bg-slate-50 rounded-3xl border border-slate-200">
                    <h3 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-3">
                        <i class="fas fa-qrcode text-primary"></i>
                        <?php echo __('Upload QR Code for Payment'); ?>
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label for="qr_name" class="form-label uppercase text-[10px] tracking-widest text-slate-400"><?php echo __('QR Code Name'); ?></label>
                            <input type="text" id="qr_name" name="qr_name" placeholder="e.g. ABA Bank" class="form-input">
                        </div>
                        <div>
                            <label class="form-label uppercase text-[10px] tracking-widest text-slate-400"><?php echo __('Select File'); ?></label>
                            <input type="file" id="payment_qr" name="payment_qr" accept="image/*" class="form-input">
                        </div>
                    </div>

                    <div id="cropper-container" class="hidden mt-6 p-4 bg-white rounded-2xl border border-slate-200">
                        <div class="text-xs font-bold text-slate-500 mb-4 uppercase"><?php echo __('Crop the image:'); ?></div>
                        <div class="max-h-[400px] overflow-hidden rounded-lg mb-4">
                            <img id="cropper-image" src="" alt="Image to crop" class="max-w-full">
                        </div>
                        <div class="flex gap-3">
                            <button type="button" id="crop-btn" class="btn-action btn-primary-gradient"><?php echo __('Crop & Save'); ?></button>
                            <button type="button" id="cancel-crop-btn" class="btn-action bg-slate-100 text-slate-700"><?php echo __('Cancel'); ?></button>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <label class="form-label flex items-center justify-between">
                        <span><?php echo __('Manage QR Codes'); ?></span>
                        <span class="text-[10px] bg-slate-100 px-2 py-0.5 rounded-full text-slate-500">Drag to reorder</span>
                    </label>
                    <?php
                    if (class_exists('Setting')) {
                        $qrs = $settingModel->getQRs();
                        if (!empty($qrs)) {
                            echo '<div id="qr-list" class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                            foreach ($qrs as $index => $qr) {
                                $qrSrc = 'data:' . ($qr['mime'] ?? 'image/png') . ';base64,' . base64_encode($qr['data']);
                                echo '<div class="qr-item settings-item group" data-id="' . $qr['id'] . '">';
                                echo '<div class="cursor-move text-slate-300 group-hover:text-primary transition-colors"><i class="fas fa-grip-vertical"></i></div>';
                                echo '<img src="' . htmlspecialchars($qrSrc) . '" alt="QR Code" class="w-16 h-16 object-contain bg-white p-1 rounded-lg border border-slate-200 shadow-sm">';
                                echo '<div class="flex-1">';
                                echo '<input type="text" value="' . htmlspecialchars($qr['name'] ?? '') . '" class="qr-name w-full bg-transparent font-semibold border-none focus:ring-0 p-0" data-id="' . $qr['id'] . '" placeholder="QR Name">';
                                echo '</div>';
                                echo '<div class="flex gap-1">';
                                echo '<button type="button" class="replace-qr p-2 text-indigo-500 hover:bg-indigo-50 rounded-lg transition-colors" data-id="' . $qr['id'] . '" title="' . __('Replace') . '"><i class="fas fa-sync-alt"></i></button>';
                                echo '<button type="button" class="delete-qr p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors" data-id="' . $qr['id'] . '" title="' . __('Delete') . '"><i class="fas fa-trash-alt"></i></button>';
                                echo '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="text-sm text-slate-500 italic p-6 bg-slate-50 rounded-3xl border border-dashed border-slate-300 flex flex-col items-center gap-2">';
                            echo '<i class="fas fa-qrcode text-3xl opacity-20"></i>';
                            echo '<span>' . __('No QR codes uploaded yet.') . '</span>';
                            echo '</div>';
                        }
                    }
                    ?>
                </div>

                <div class="flex items-center gap-4 pt-8">
                    <button type="submit" class="btn-action btn-primary-gradient px-8">
                        <i class="fas fa-save"></i>
                        <?php echo __('Save Settings'); ?>
                    </button>
                    <button type="reset" class="btn-action btn-secondary-light">
                        <i class="fas fa-undo"></i>
                        <?php echo __('Reset'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Shifts Tab -->
        <div id="shifts-tab" class="tab-content <?php echo $activeTab !== 'shifts' ? 'hidden' : ''; ?>">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-xl font-bold text-slate-800"><?php echo __('Sports Shifts Management'); ?></h2>
                    <p class="text-slate-500 text-sm mt-1">Configure operational hours and specialized pricing for time slots</p>
                </div>
                <button type="button" id="add-shift-btn" class="btn-action btn-primary-gradient">
                    <i class="fas fa-plus"></i>
                    <?php echo __('Add New Shift'); ?>
                </button>
            </div>

            <div class="overflow-x-auto rounded-3xl border border-slate-200 shadow-sm bg-white">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Name'); ?></th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Time Range'); ?></th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Price/Hr'); ?></th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Status'); ?></th>
                            <th class="px-6 py-4 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php
                        require_once __DIR__ . '/../models/SportsShift.php';
                        $shiftModel = new SportsShift();
                        $shifts = $shiftModel->getAll();
                        foreach ($shifts as $shift): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-bold text-slate-700"><?php echo htmlspecialchars($shift['name']); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2 text-sm text-slate-500">
                                    <i class="far fa-clock text-indigo-400"></i>
                                    <span><?php echo htmlspecialchars($shift['start_time']); ?> - <?php echo htmlspecialchars($shift['end_time']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-bold text-indigo-600">
                                    <?php
                                    $shiftPrice = $m->getValue('shift_price_' . $shift['id']);
                                    if (empty($shiftPrice)) $shiftPrice = '0.00';
                                    if ($bookingCurrency === 'riel') {
                                        $shiftPrice = $shiftPrice * $exchangeRate;
                                        echo number_format($shiftPrice, 0) . ' ៛';
                                    } else {
                                        echo '$' . number_format($shiftPrice, 2);
                                    }
                                    ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 text-[10px] font-bold rounded-full <?php echo $shift['is_active'] ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600'; ?>">
                                    <?php echo $shift['is_active'] ? __('Active') : __('Inactive'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <button type="button" class="edit-shift-btn p-2 text-indigo-500 hover:bg-indigo-50 rounded-lg transition-colors" data-id="<?php echo $shift['id']; ?>" data-name="<?php echo htmlspecialchars($shift['name']); ?>" data-start="<?php echo htmlspecialchars($shift['start_time']); ?>" data-end="<?php echo htmlspecialchars($shift['end_time']); ?>" data-price="<?php echo htmlspecialchars($shiftPrice); ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="post" action="?action=toggle_shift&id=<?php echo $shift['id']; ?>" class="inline">
                                        <button type="submit" class="p-2 text-amber-500 hover:bg-amber-50 rounded-lg transition-colors" title="<?php echo $shift['is_active'] ? __('Deactivate') : __('Activate'); ?>">
                                            <i class="fas <?php echo $shift['is_active'] ? 'fa-power-off' : 'fa-play'; ?>"></i>
                                        </button>
                                    </form>
                                    <form method="post" action="?action=delete_shift&id=<?php echo $shift['id']; ?>" class="inline" onsubmit="return handleShiftDelete(this);">
                                        <button type="submit" class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors delete-shift-btn" data-shift-id="<?php echo $shift['id']; ?>">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Modern Shift Modal -->
            <div id="shift-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 z-[60] transition-all duration-300">
                <div class="glass-card p-8 w-full max-w-md shadow-2xl scale-95 transition-transform duration-300">
                    <div class="flex items-center justify-between mb-8">
                        <h3 id="modal-title" class="text-2xl font-bold text-slate-800"><?php echo __('Add New Shift'); ?></h3>
                        <button type="button" onclick="closeShiftModal()" class="text-slate-400 hover:text-slate-600 bg-slate-100 p-2 rounded-xl transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <form id="shift-form" method="post" action="?action=save_shift" class="space-y-6">
                        <input type="hidden" name="shift_id" id="shift_id">
                        <div>
                            <label class="form-label"><?php echo __('Shift Name'); ?></label>
                            <input type="text" name="name" id="shift_name" required class="form-input" placeholder="e.g. Morning Rush">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label"><?php echo __('Start Time'); ?></label>
                                <input type="time" name="start_time" id="shift_start" required class="form-input">
                            </div>
                            <div>
                                <label class="form-label"><?php echo __('End Time'); ?></label>
                                <input type="time" name="end_time" id="shift_end" required class="form-input">
                            </div>
                        </div>
                        <div>
                            <label class="form-label"><?php echo __('Price per Hour'); ?></label>
                            <div class="relative">
                                <input type="number" name="price_per_hour" id="shift_price" step="0.01" min="0" class="form-input py-4 pr-16 text-xl font-bold">
                                <div class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold"><?php echo $bookingCurrency === 'riel' ? '៛' : '$'; ?></div>
                            </div>
                        </div>
                        <div class="flex gap-3 pt-4">
                            <button type="submit" class="btn-action btn-primary-gradient flex-1 justify-center">
                                <i class="fas fa-save"></i>
                                <?php echo __('Save Shift'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Table Prices Tab -->
        <div id="table_prices-tab" class="tab-content <?php echo $activeTab !== 'table_prices' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-8">
                <input type="hidden" name="tab" value="table_prices">
                
                <div class="grid grid-cols-1 gap-8">
                    <!-- Small Table Card -->
                    <div class="p-8 bg-blue-50/50 rounded-3xl border border-blue-100 shadow-sm">
                        <div class="flex items-center gap-4 mb-8">
                            <div class="w-12 h-12 bg-blue-600 text-white rounded-2xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-table-tennis text-xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-blue-900">តារាងតូច (Small Tables)</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold text-blue-400 uppercase tracking-widest px-1">ថ្ងៃធម្មតា (Normal Days)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-white p-4 rounded-2xl border border-blue-100 shadow-sm relative overflow-hidden group">
                                        <div class="absolute top-0 right-0 p-2 opacity-10 group-hover:scale-125 transition-transform"><i class="fas fa-sun text-2xl"></i></div>
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">ព្រឹក (Morning)</label>
                                        <input type="number" name="table_price_small_normal_morning" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_small_normal_morning') ?? '4.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                    <div class="bg-white p-4 rounded-2xl border border-blue-100 shadow-sm relative overflow-hidden group">
                                        <div class="absolute top-0 right-0 p-2 opacity-10 group-hover:scale-125 transition-transform"><i class="fas fa-cloud-sun text-2xl"></i></div>
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">ល្ងាច (Afternoon)</label>
                                        <input type="number" name="table_price_small_normal_afternoon" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_small_normal_afternoon') ?? '6.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                    <div class="bg-white p-4 rounded-2xl border border-blue-100 shadow-sm relative overflow-hidden group">
                                        <div class="absolute top-0 right-0 p-2 opacity-10 group-hover:scale-125 transition-transform"><i class="fas fa-moon text-2xl"></i></div>
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">យប់ (Night)</label>
                                        <input type="number" name="table_price_small_normal_night" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_small_normal_night') ?? '10.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold text-indigo-400 uppercase tracking-widest px-1">សៅរ៍/អាទិត្យ/បុណ្យ (Weekends)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-indigo-600 p-4 rounded-2xl border border-indigo-500 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-indigo-200 uppercase mb-2 block">ព្រឹក (Morning)</label>
                                        <input type="number" name="table_price_small_weekend_morning" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_small_weekend_morning') ?? '6.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                    <div class="bg-indigo-600 p-4 rounded-2xl border border-indigo-500 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-indigo-200 uppercase mb-2 block">ល្ងាច (Afternoon)</label>
                                        <input type="number" name="table_price_small_weekend_afternoon" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_small_weekend_afternoon') ?? '8.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                    <div class="bg-indigo-600 p-4 rounded-2xl border border-indigo-500 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-indigo-200 uppercase mb-2 block">យប់ (Night)</label>
                                        <input type="number" name="table_price_small_weekend_night" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_small_weekend_night') ?? '10.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Big Table (Back) Card -->
                    <div class="p-8 bg-emerald-50/50 rounded-3xl border border-emerald-100 shadow-sm">
                        <div class="flex items-center gap-4 mb-8">
                            <div class="w-12 h-12 bg-emerald-600 text-white rounded-2xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-futbol text-xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-emerald-900">តារាងធំ ខាងក្រោយ (Big Tables Back)</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold text-emerald-400 uppercase tracking-widest px-1">ថ្ងៃធម្មតា (Normal Days)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-white p-4 rounded-2xl border border-emerald-100 shadow-sm relative overflow-hidden group">
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">ព្រឹក (Morning)</label>
                                        <input type="number" name="table_price_big_back_normal_morning" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_back_normal_morning') ?? '12.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                    <div class="bg-white p-4 rounded-2xl border border-emerald-100 shadow-sm relative overflow-hidden group">
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">ល្ងាច (Afternoon)</label>
                                        <input type="number" name="table_price_big_back_normal_afternoon" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_back_normal_afternoon') ?? '18.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                    <div class="bg-white p-4 rounded-2xl border border-emerald-100 shadow-sm relative overflow-hidden group">
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">យប់ (Night)</label>
                                        <input type="number" name="table_price_big_back_normal_night" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_back_normal_night') ?? '24.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold text-emerald-600 uppercase tracking-widest px-1">សៅរ៍/អាទិត្យ/បុណ្យ (Weekends)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-emerald-700 p-4 rounded-2xl border border-emerald-600 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-emerald-200 uppercase mb-2 block">ព្រឹក (Morning)</label>
                                        <input type="number" name="table_price_big_back_weekend_morning" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_back_weekend_morning') ?? '18.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                    <div class="bg-emerald-700 p-4 rounded-2xl border border-emerald-600 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-emerald-200 uppercase mb-2 block">ល្ងាច (Afternoon)</label>
                                        <input type="number" name="table_price_big_back_weekend_afternoon" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_back_weekend_afternoon') ?? '24.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                    <div class="bg-emerald-700 p-4 rounded-2xl border border-emerald-600 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-emerald-200 uppercase mb-2 block">យប់ (Night)</label>
                                        <input type="number" name="table_price_big_back_weekend_night" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_back_weekend_night') ?? '30.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Big Table (Front) Card -->
                    <div class="p-8 bg-purple-50/50 rounded-3xl border border-purple-100 shadow-sm">
                        <div class="flex items-center gap-4 mb-8">
                            <div class="w-12 h-12 bg-purple-600 text-white rounded-2xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-volleyball-ball text-xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-purple-900">តារាងធំ ខាងមុខ (Big Tables Front)</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold text-purple-400 uppercase tracking-widest px-1">ថ្ងៃធម្មតា (Normal Days)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-white p-4 rounded-2xl border border-purple-100 shadow-sm relative overflow-hidden group">
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">ព្រឹក (Morning)</label>
                                        <input type="number" name="table_price_big_front_normal_morning" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_front_normal_morning') ?? '18.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                    <div class="bg-white p-4 rounded-2xl border border-purple-100 shadow-sm relative overflow-hidden group">
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">ល្ងាច (Afternoon)</label>
                                        <input type="number" name="table_price_big_front_normal_afternoon" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_front_normal_afternoon') ?? '24.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                    <div class="bg-white p-4 rounded-2xl border border-purple-100 shadow-sm relative overflow-hidden group">
                                        <label class="text-[10px] font-bold text-slate-400 uppercase mb-2 block">យប់ (Night)</label>
                                        <input type="number" name="table_price_big_front_normal_night" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_front_normal_night') ?? '30.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <h4 class="text-xs font-bold text-purple-600 uppercase tracking-widest px-1">សៅរ៍/អាទិត្យ/បុណ្យ (Weekends)</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="bg-purple-700 p-4 rounded-2xl border border-purple-600 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-purple-200 uppercase mb-2 block">ព្រឹក (Morning)</label>
                                        <input type="number" name="table_price_big_front_weekend_morning" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_front_weekend_morning') ?? '24.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                    <div class="bg-purple-700 p-4 rounded-2xl border border-purple-600 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-purple-200 uppercase mb-2 block">ល្ងាច (Afternoon)</label>
                                        <input type="number" name="table_price_big_front_weekend_afternoon" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_front_weekend_afternoon') ?? '30.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                    <div class="bg-purple-700 p-4 rounded-2xl border border-purple-600 shadow-sm relative overflow-hidden group text-white">
                                        <label class="text-[10px] font-bold text-purple-200 uppercase mb-2 block">យប់ (Night)</label>
                                        <input type="number" name="table_price_big_front_weekend_night" step="0.01" value="<?php echo htmlspecialchars($m->getValue('table_price_big_front_weekend_night') ?? '36.00'); ?>" class="w-full text-xl font-bold bg-transparent border-none p-0 focus:ring-0 text-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 pt-8">
                    <button type="submit" class="btn-action btn-primary-gradient px-8">
                        <i class="fas fa-save"></i>
                        <?php echo __('Save Settings'); ?>
                    </button>
                    <button type="reset" class="btn-action btn-secondary-light">
                        <i class="fas fa-undo"></i>
                        <?php echo __('Reset'); ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Users Tab -->
        <?php if ($_SESSION['user']['role'] === 'super_admin' || in_array('users', $_SESSION['user']['sidebar_permissions'] ?? [])): ?>
        <div id="users-tab" class="tab-content <?php echo $activeTab !== 'users' ? 'hidden' : ''; ?>">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h2 class="text-xl font-bold text-slate-800"><?php echo __('User Management'); ?></h2>
                    <p class="text-slate-500 text-sm mt-1">Control access levels and manage administrative accounts</p>
                </div>
                <a href="?action=create_user" class="btn-action btn-primary-gradient">
                    <i class="fas fa-user-plus"></i>
                    <?php echo __('Create New User'); ?>
                </a>
            </div>

            <div class="overflow-x-auto rounded-3xl border border-slate-200 shadow-sm bg-white">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('User Account'); ?></th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Permission Role'); ?></th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Status'); ?></th>
                            <th class="px-6 py-4 text-left text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Added On'); ?></th>
                            <th class="px-6 py-4 text-right text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo __('Actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-slate-100 text-slate-600 rounded-full flex items-center justify-center font-bold">
                                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                    </div>
                                    <span class="font-bold text-slate-700"><?php echo htmlspecialchars($user['username']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 bg-indigo-50 text-indigo-600 rounded-lg font-medium text-xs border border-indigo-100 uppercase">
                                    <?php echo htmlspecialchars($user['role']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 text-[10px] font-bold rounded-full <?php echo $user['is_active'] ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600'; ?>">
                                    <?php echo $user['is_active'] ? __('Active') : __('Inactive'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm text-slate-500"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="?action=edit_user&id=<?php echo $user['id']; ?>" class="p-2 text-indigo-500 hover:bg-indigo-50 rounded-lg transition-colors" title="<?php echo __('Edit'); ?>">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="post" action="?action=toggle_user&id=<?php echo $user['id']; ?>" class="inline">
                                        <button type="submit" class="p-2 text-amber-500 hover:bg-amber-50 rounded-lg transition-colors" title="<?php echo $user['is_active'] ? __('Deactivate') : __('Activate'); ?>">
                                            <i class="fas <?php echo $user['is_active'] ? 'fa-user-lock' : 'fa-user-check'; ?>"></i>
                                        </button>
                                    </form>
                                    <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                                    <form method="post" action="?action=delete_user&id=<?php echo $user['id']; ?>" class="inline" onsubmit="return handleUserDelete(this);">
                                        <button type="submit" class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors delete-user-btn" data-user-id="<?php echo $user['id']; ?>" title="<?php echo __('Delete'); ?>">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        <!-- Telegram Tab -->
        <div id="telegram-tab" class="tab-content <?php echo $activeTab !== 'telegram' ? 'hidden' : ''; ?>">
            <form action="?action=settings" method="post" class="space-y-6">
                <input type="hidden" name="tab" value="telegram">
                
                <div class="glass-card p-6 bg-indigo-50/50 border-indigo-100 mb-8">
                    <h3 class="text-xl font-bold text-indigo-900 mb-4 flex items-center gap-2">
                        <i class="fab fa-telegram text-indigo-600"></i>
                        <?php echo __('Telegram Bot Configuration'); ?>
                    </h3>
                    <p class="text-sm text-indigo-700 leading-relaxed mb-6">
                        <?php echo __('Configure your Telegram bot to receive real-time notifications for bookings, stock updates, sales, and shift closings.'); ?>
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="telegram_bot_token" class="form-label"><?php echo __('Bot Token'); ?></label>
                            <input type="text" id="telegram_bot_token" name="telegram_bot_token" value="<?php echo htmlspecialchars($settingModel->getValue('telegram_bot_token') ?: ''); ?>" class="form-input" placeholder="123456789:ABCDefGhIjK...">
                        </div>
                        <div>
                            <label for="telegram_chat_id" class="form-label"><?php echo __('Chat ID / Group ID'); ?></label>
                            <input type="text" id="telegram_chat_id" name="telegram_chat_id" value="<?php echo htmlspecialchars($settingModel->getValue('telegram_chat_id') ?: ''); ?>" class="form-input" placeholder="-1001234567890">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
                    <div class="space-y-6">
                        <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                            <i class="fas fa-layer-group text-primary"></i>
                            <?php echo __('Topic Thread IDs (Optional)'); ?>
                        </h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="telegram_topic_booking" class="form-label"><?php echo __('Table Bookings Topic ID'); ?></label>
                                <input type="text" id="telegram_topic_booking" name="telegram_topic_booking" value="<?php echo htmlspecialchars($settingModel->getValue('telegram_topic_booking') ?: ''); ?>" class="form-input" placeholder="e.g. 2">
                            </div>
                            <div>
                                <label for="telegram_topic_stock" class="form-label"><?php echo __('Stock In Topic ID'); ?></label>
                                <input type="text" id="telegram_topic_stock" name="telegram_topic_stock" value="<?php echo htmlspecialchars($settingModel->getValue('telegram_topic_stock') ?: ''); ?>" class="form-input" placeholder="e.g. 5">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <h3 class="text-lg font-bold text-slate-800 flex items-center gap-2 pt-0 md:pt-7">
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <label for="telegram_topic_sale" class="form-label"><?php echo __('POS Sales Topic ID'); ?></label>
                                <input type="text" id="telegram_topic_sale" name="telegram_topic_sale" value="<?php echo htmlspecialchars($settingModel->getValue('telegram_topic_sale') ?: ''); ?>" class="form-input" placeholder="e.g. 8">
                            </div>
                            <div>
                                <label for="telegram_topic_shift" class="form-label"><?php echo __('Shift Close Topic ID'); ?></label>
                                <input type="text" id="telegram_topic_shift" name="telegram_topic_shift" value="<?php echo htmlspecialchars($settingModel->getValue('telegram_topic_shift') ?: ''); ?>" class="form-input" placeholder="e.g. 10">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-8">
                    <h3 class="text-xl font-bold text-slate-800 flex items-center gap-3">
                        <i class="fas fa-envelope-open-text text-indigo-500"></i>
                        <?php echo __('Message Templates'); ?>
                    </h3>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                        <!-- Templates Inputs -->
                        <div class="space-y-6">
                            <?php
                            $templates = [
                                'booking' => [
                                    'label' => __('Table Booking Template'),
                                    'default' => "📦 <b>ការកក់តារាងថ្មី</b>\n🏟️ តារាង: {table_name}\n👤 អតិថិជន: {customer_name}\n📞 ទូរស័ព្ទ: {phone}\n📅 ថ្ងៃកក់: {booking_date}\n⏰ ម៉ោងលេង: {start_time}\n⏱️ រយៈពេល: {duration} ម៉ោង\n💰 តម្លៃសរុប: {total_price} {currency}",
                                    'vars' => '{table_name}, {customer_name}, {phone}, {booking_date}, {start_time}, {duration}, {total_price}, {currency}'
                                ],
                                'stock' => [
                                    'label' => __('Stock Update Template'),
                                    'default' => "📦 <b>បច្ចុប្បន្នភាពស្តុក</b>\n🛍️ ផលិតផល: {product_name}\n🔢 ស្តុកចាស់: {old_stock}\n🔢 ស្តុកថ្មី: {new_stock}",
                                    'vars' => '{product_name}, {old_stock}, {new_stock}, {add_stock}'
                                ],
                                'sale' => [
                                    'label' => __('POS Sale Template'),
                                    'default' => "🛒 <b>ការលក់ថ្មី (POS)</b>\n🧾 វិក្កយបត្រ: #{receipt_number}\n🏟️ តារាង: {table_name}\n📋 ទំនិញ:\n{items}\n💰 សរុប: {total_price} USD\n👤 អ្នកលក់: {seller_name}",
                                    'vars' => '{receipt_number}, {table_name}, {items}, {total_price}, {seller_name}'
                                ],
                                'payment' => [
                                    'label' => __('Table Payment Template'),
                                    'default' => "💰 <b>ការទូទាត់ថ្លៃតារាង</b>\n🏟️ តារាង: {table_name}\n💵 ចំនួនទឹកប្រាក់: {total_price} {currency}",
                                    'vars' => '{table_name}, {total_price}, {currency}'
                                ],
                                'receipt' => [
                                    'label' => __('Shift Receipt Template'),
                                    'default' => "🏁 <b>របាយការណ៍បិទវេន</b>\n📅 ថ្ងៃ: {date}\n🛒 លក់ POS: {pos_sales} USD\n🏟️ លក់តារាង: {table_sales} USD\n💰 សរុប: {grand_total} USD\n---\n💵 លុយរាប់បាន: {cash_count}\n📉 លើស/ខ្វះ: {short_over}\n👤 អ្នកបិទ: {cashier}",
                                    'vars' => '{date}, {pos_sales}, {table_sales}, {grand_total}, {cash_count}, {short_over}, {cashier}'
                                ],
                                'shift' => [
                                    'label' => __('Shift Close Template'),
                                    'default' => "🏁 <b>បិទវេនការងារ</b>\n👤 អ្នកបិទវេន: {cashier_name}\n💵 លក់បានសរុប: {total_sales} USD\n⏱️ រយៈពេលវេន: {duration}\n💰 សាច់ប្រាក់ក្នុងថត: {net_cash} USD",
                                    'vars' => '{cashier_name}, {total_sales}, {duration}, {net_cash}'
                                ]
                            ];

                            foreach ($templates as $key => $tpl):
                                $val = $settingModel->getValue('telegram_template_' . $key) ?: $tpl['default'];
                            ?>
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <label for="telegram_template_<?php echo $key; ?>" class="form-label text-slate-700"><?php echo $tpl['label']; ?></label>
                                        <span class="text-[10px] text-slate-400 font-mono"><?php echo $tpl['vars']; ?></span>
                                    </div>
                                    <textarea id="telegram_template_<?php echo $key; ?>" name="telegram_template_<?php echo $key; ?>" rows="4" class="form-textarea font-mono text-sm border-slate-200 focus:border-indigo-500" data-type="<?php echo $key; ?>"><?php echo htmlspecialchars($val); ?></textarea>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Live Preview -->
                        <div class="space-y-6">
                            <div class="flex items-center justify-between">
                                <h4 class="text-sm font-bold text-slate-500 uppercase tracking-widest"><?php echo __('Live Preview'); ?></h4>
                                <select id="preview_type" class="text-xs bg-slate-100 border-none rounded-lg px-2 py-1 font-bold text-slate-600 focus:ring-0">
                                    <option value="booking"><?php echo __('Booking'); ?></option>
                                    <option value="stock"><?php echo __('Stock'); ?></option>
                                    <option value="sale"><?php echo __('POS Sale'); ?></option>
                                    <option value="payment"><?php echo __('Table Payment'); ?></option>
                                    <option value="receipt"><?php echo __('Shift Receipt'); ?></option>
                                    <option value="shift"><?php echo __('Shift Close'); ?></option>
                                </select>
                            </div>

                            <div class="iphone-mockup mx-auto max-w-[300px]">
                                <div class="bg-[#1c242d] rounded-[40px] p-4 border-[8px] border-[#2c3e50] shadow-2xl min-h-[500px] relative overflow-hidden flex flex-col">
                                    <!-- Telegram Header -->
                                    <div class="flex items-center gap-3 pb-3 border-b border-white/5 mb-4">
                                        <div class="w-10 h-10 bg-indigo-500 rounded-full flex items-center justify-center text-white font-bold text-lg">B</div>
                                        <div>
                                            <div class="text-white text-sm font-bold">Sport Bot</div>
                                            <div class="text-[#2fa6d9] text-[10px]">bot</div>
                                        </div>
                                    </div>

                                    <!-- Message Bubble -->
                                    <div class="flex-1 space-y-4">
                                        <div class="bg-[#212d3b] text-white p-3 rounded-2xl rounded-tl-none shadow-md text-sm leading-relaxed whitespace-pre-wrap font-sans" id="telegram-message-preview">
                                            <!-- Message content here -->
                                        </div>
                                    </div>

                                    <!-- Telegram Input -->
                                    <div class="pt-3 border-t border-white/5">
                                        <div class="bg-[#2b3949] h-8 rounded-full"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-6">
                    <button type="submit" name="save_telegram" class="btn-action btn-primary-gradient w-full md:w-auto">
                        <i class="fas fa-save"></i>
                        <?php echo __('Save Telegram Settings'); ?>
                    </button>
                    <p class="text-xs text-slate-400 mt-4">
                        <i class="fas fa-info-circle mr-1"></i>
                        <?php echo __('To find your Chat ID, add your bot to the group and use @userinfobot or check the bot API updates.'); ?>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Sidebar: Stats & Help -->
    <div class="space-y-6">
        <div class="glass-card p-6">
            <h3 class="text-sm font-bold text-slate-400 uppercase tracking-widest mb-6 flex items-center gap-2">
                <i class="fas fa-chart-line text-primary"></i>
                <?php echo __('System Quick Stats'); ?>
            </h3>
            <div class="space-y-4">
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                    <span class="text-xs text-slate-500 font-medium"><?php echo __('Total Users'); ?></span>
                    <span class="text-sm font-bold text-slate-700"><?php echo count($users); ?></span>
                </div>
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                    <span class="text-xs text-slate-500 font-medium"><?php echo __('Total Shifts'); ?></span>
                    <span class="text-sm font-bold text-slate-700"><?php echo count($shifts); ?></span>
                </div>
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl">
                    <span class="text-xs text-slate-500 font-medium"><?php echo __('Active Currency'); ?></span>
                    <span class="text-xs font-bold px-2 py-0.5 bg-indigo-100 text-indigo-600 rounded-lg">USD/RIEL</span>
                </div>
            </div>
        </div>

        <div class="glass-card p-6 bg-gradient-to-br from-indigo-600 to-purple-700 text-white border-none">
            <h3 class="text-sm font-bold text-indigo-200 uppercase tracking-widest mb-4"><?php echo __('Need Help?'); ?></h3>
            <p class="text-xs text-indigo-100 leading-relaxed mb-6 opacity-80">
                <?php echo __('Configure your system settings carefully. These changes affect the entire dashboard and booking flow.'); ?>
            </p>
            <div class="space-y-3">
                <a href="#" class="flex items-center gap-3 p-3 bg-white/10 hover:bg-white/20 rounded-xl transition-colors text-xs font-medium">
                    <i class="fas fa-book-open"></i>
                    <?php echo __('Documentation'); ?>
                </a>
                <a href="#" class="flex items-center gap-3 p-3 bg-white/10 hover:bg-white/20 rounded-xl transition-colors text-xs font-medium">
                    <i class="fas fa-headset"></i>
                    <?php echo __('Support Desk'); ?>
                </a>
            </div>
        </div>

        <div class="text-center p-4">
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest"><?php echo __('System Version'); ?> 2.4.0</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Premium Tab Switching
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Update buttons
            tabBtns.forEach(b => {
                b.classList.remove('bg-blue-500', 'text-white');
                b.classList.add('bg-gray-200', 'text-black');
            });
            this.classList.remove('bg-gray-200', 'text-black');
            this.classList.add('bg-blue-500', 'text-white');
            
            // Update content with animation
            tabContents.forEach(content => {
                content.classList.add('hidden');
                if(content.id === tabId + '-tab') {
                    content.classList.remove('hidden');
                }
            });

            // Update URL without reload
            const url = new URL(window.location);
            url.searchParams.set('tab', tabId);
            window.history.pushState({}, '', url);
        });
    });

    // Auto-scroll to active tab on mobile
    const activeTab = document.querySelector('.tab-btn.bg-blue-500'); // Assuming active tab has these classes
    if (activeTab && window.innerWidth < 768) {
        activeTab.scrollIntoView({ behavior: 'smooth', inline: 'center' });
    }
});

// Price Type Switching
document.getElementById('price_type_select').addEventListener('change', function() {
    ['normal', 'weekend', 'holiday'].forEach(type => {
        const div = document.getElementById(type + '_price_div');
        if (div) div.classList.add('hidden');
    });
    const selectedDiv = document.getElementById(this.value + '_price_div');
    if (selectedDiv) selectedDiv.classList.remove('hidden');
});

// Drag & Drop Sorting Enhancement
$(function() {
    $("#qr-list, #poster-list, #table-images-list").sortable({
        handle: ".cursor-move",
        placeholder: "bg-slate-50 border-2 border-dashed border-indigo-200 rounded-2xl h-16",
        update: function(event, ui) {
            // Visual feedback on drop
            ui.item.addClass('ring-2 ring-primary ring-offset-2').delay(500).queue(function() {
                $(this).removeClass('ring-2 ring-primary ring-offset-2').dequeue();
            });
        }
    });
});

function closeShiftModal() {
    const modal = document.getElementById('shift-modal');
    const content = modal.querySelector('.glass-card');
    content.style.transform = 'scale(0.95)';
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.classList.add('hidden');
        modal.style.opacity = '';
        content.style.transform = '';
    }, 300);
}

document.getElementById('add-shift-btn').addEventListener('click', () => {
    document.getElementById('modal-title').textContent = "<?php echo __('Add New Shift'); ?>";
    document.getElementById('shift-form').reset();
    document.getElementById('shift_id').value = '';
    const modal = document.getElementById('shift-modal');
    modal.classList.remove('hidden');
    // Simple entry animation
});
</script>
<script>
    // The original tab switching logic is replaced by the new one above.
    // document.querySelectorAll('.tab-btn').forEach(btn => {
    //     btn.addEventListener('click', function() {
    //         document.querySelectorAll('.tab-btn').forEach(b => {
    //             b.classList.remove('bg-blue-500', 'text-white');
    //             b.classList.add('bg-gray-200', 'text-black');
    //         });
    //         this.classList.remove('bg-gray-200', 'text-black');
    //         this.classList.add('bg-blue-500', 'text-white');
    //         document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
    //         document.getElementById(this.dataset.tab + '-tab').classList.remove('hidden');
    //     });
    // });

    // Click Tracking System for Delete Protection
    class DeleteProtection {
        constructor() {
            this.clickCounts = new Map();
            this.clickTimers = new Map();
            this.requiredClicks = 2;
            this.timeWindow = 3000; // 3 seconds
        }

        handleDeleteClick(button, deleteFunction) {
            const buttonId = button.dataset.id || button.id || Math.random().toString(36);
            
            if (!this.clickCounts.has(buttonId)) {
                this.clickCounts.set(buttonId, 0);
            }
            
            const currentCount = this.clickCounts.get(buttonId) + 1;
            this.clickCounts.set(buttonId, currentCount);
            
            // Clear existing timer
            if (this.clickTimers.has(buttonId)) {
                clearTimeout(this.clickTimers.get(buttonId));
            }
            
            if (currentCount < this.requiredClicks) {
                // Show progress indicator
                this.showProgress(button, currentCount);
                
                // Set timer to reset count
                this.clickTimers.set(buttonId, setTimeout(() => {
                    this.clickCounts.set(buttonId, 0);
                    this.resetProgress(button);
                }, this.timeWindow));
                
                return false; // Prevent deletion
            } else {
                // Reset and execute delete
                this.clickCounts.set(buttonId, 0);
                clearTimeout(this.clickTimers.get(buttonId));
                this.clickTimers.delete(buttonId);
                this.resetProgress(button);
                
                return deleteFunction(); // Execute the actual delete
            }
        }

        showProgress(button, clickCount) {
            const originalText = button.textContent;
            const progress = (clickCount / this.requiredClicks) * 100;
            
            button.style.position = 'relative';
            button.style.overflow = 'hidden';
            
            // Add progress bar
            let progressBar = button.querySelector('.delete-progress');
            if (!progressBar) {
                progressBar = document.createElement('div');
                progressBar.className = 'delete-progress';
                progressBar.style.cssText = `
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    height: 3px;
                    background: linear-gradient(90deg, #ef4444, #dc2626);
                    transition: width 0.3s ease;
                    border-radius: 0 0 4px 4px;
                `;
                button.appendChild(progressBar);
            }
            
            progressBar.style.width = progress + '%';
            
            // Update button text
            button.innerHTML = button.innerHTML.replace(originalText, 
                `<?php echo __('Confirm Delete'); ?> (${clickCount}/${this.requiredClicks})`);
            
            // Add shake animation
            button.style.animation = 'shake 0.5s ease-in-out';
            setTimeout(() => {
                button.style.animation = '';
            }, 500);
        }

        resetProgress(button) {
            const progressBar = button.querySelector('.delete-progress');
            if (progressBar) {
                progressBar.style.width = '0%';
                setTimeout(() => progressBar.remove(), 300);
            }
            
            // Reset button text
            button.innerHTML = button.innerHTML.replace(/<?php echo __('Confirm Delete'); ?>\s*\(\d+\/\d+\)/, '<?php echo __('Delete'); ?>');
        }
    }

    // Initialize delete protection
    const deleteProtection = new DeleteProtection();

    // Add CSS for animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-2px); }
            20%, 40%, 60%, 80% { transform: translateX(2px); }
        }
        
        .delete-progress {
            transition: width 0.3s ease;
        }
        
        .delete-confirm-text {
            color: #dc2626 !important;
            font-weight: bold;
        }
    `;
    document.head.appendChild(style);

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

        // Delete QR with protection
        $(document).on("click", ".delete-qr", function(e) {
            e.preventDefault();
            const button = this;
            const id = $(this).data("id");
            
            const deleteFunction = function() {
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
                return true;
            };
            
            return deleteProtection.handleDeleteClick(button, deleteFunction);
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

        // Delete Poster with protection
        $(document).on("click", ".delete-poster", function(e) {
            e.preventDefault();
            const button = this;
            const id = $(this).data("id");
            
            const deleteFunction = function() {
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
                return true;
            };
            
            return deleteProtection.handleDeleteClick(button, deleteFunction);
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

        // Table images management
        $("#table-images-list").sortable({
            handle: ".cursor-move",
            update: function(event, ui) {
                var order = [];
                $("#table-images-list .table-config-item").each(function(index) {
                    order.push({number: $(this).data("number"), order: index + 1});
                });
                // Send order to server
                fetch("?action=update_table_image_order", {
                    method: "POST",
                    headers: {"Content-Type": "application/json"},
                    body: JSON.stringify({order: order})
                }).then(response => response.json()).then(data => {
                    if (data.success) {
                        // Update the displayed numbers to reflect new order
                        $("#table-images-list .table-config-item").each(function(index) {
                            const newNumber = index + 1;
                            $(this).attr('data-number', newNumber);
                            $(this).find('.table-number').val(newNumber);
                            $(this).find('.table-name').attr('data-number', newNumber);
                        });
                    } else {
                        console.error("Failed to update table image order:", data.error);
                        alert("Failed to save table order: " + (data.error || "Unknown error"));
                        // Revert sort
                        $("#table-images-list").sortable("cancel");
                    }
                }).catch(error => {
                    console.error("Error updating table image order:", error);
                    alert("Error saving table order");
                    $("#table-images-list").sortable("cancel");
                });
            }
        });

        // Update table name on change
        $(document).on("blur", ".table-name", function() {
            var number = $(this).data("number");
            var name = $(this).val();
            fetch("?action=update_table_image", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({number: number, name: name})
            }).then(response => response.json()).then(data => {
                if (!data.success) {
                    console.error("Failed to update table name:", data.error);
                    alert("Failed to save table name: " + (data.error || "Unknown error"));
                }
            }).catch(error => {
                console.error("Error updating table name:", error);
                alert("Error saving table name");
            });
        });

        // Sort tables by type
        document.getElementById('sort-tables-by-type').addEventListener('click', function() {
            // Get table type mappings
            const smallNumbers = document.getElementById('table_type_small_numbers').value.split(',').map(n => parseInt(n.trim())).filter(n => !isNaN(n));
            const bigBackNumbers = document.getElementById('table_type_big_back_numbers').value.split(',').map(n => parseInt(n.trim())).filter(n => !isNaN(n));
            const bigFrontNumbers = document.getElementById('table_type_big_front_numbers').value.split(',').map(n => parseInt(n.trim())).filter(n => !isNaN(n));
            
            // Get all table items
            const items = Array.from(document.querySelectorAll('.table-config-item'));
            
            // Sort items by type priority: small -> big back -> big front
            items.sort((a, b) => {
                const numA = parseInt(a.getAttribute('data-number'));
                const numB = parseInt(b.getAttribute('data-number'));
                
                // Determine type priority (lower number = higher priority)
                const getTypePriority = (num) => {
                    if (smallNumbers.includes(num)) return 1;
                    if (bigBackNumbers.includes(num)) return 2;
                    if (bigFrontNumbers.includes(num)) return 3;
                    return 4; // Unknown type goes last
                };
                
                const priorityA = getTypePriority(numA);
                const priorityB = getTypePriority(numB);
                
                if (priorityA !== priorityB) {
                    return priorityA - priorityB;
                }
                
                // If same type, sort by number
                return numA - numB;
            });
            
            // Create order array with original numbers before reordering
            const order = [];
            items.forEach((item, index) => {
                const originalNumber = parseInt(item.getAttribute('data-number'));
                order.push({number: originalNumber, order: index + 1});
            });
            
            // Reorder DOM elements
            const container = document.getElementById('table-images-list');
            items.forEach(item => container.appendChild(item));
            
            // Update numbers in UI
            items.forEach((item, index) => {
                const newNumber = index + 1;
                item.setAttribute('data-number', newNumber);
                item.querySelector('.table-number').value = newNumber;
                item.querySelector('.table-name').setAttribute('data-number', newNumber);
            });
            
            // Send new order to server
            fetch("?action=update_table_image_order", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({order: order})
            }).then(response => response.json()).then(data => {
                if (!data.success) {
                    console.error("Failed to update table order:", data.error);
                    alert("Failed to save table order: " + (data.error || "Unknown error"));
                }
            }).catch(error => {
                console.error("Error updating table order:", error);
                alert("Error saving table order");
            });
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

        // Handle shift deletion with protection
        function handleShiftDelete(form) {
            const button = form.querySelector('.delete-shift-btn');
            const shiftId = button.dataset.shiftId;
            
            const deleteFunction = function() {
                form.submit();
                return true;
            };
            
            return deleteProtection.handleDeleteClick(button, deleteFunction);
        }

        // Handle user deletion with protection
        function handleUserDelete(form) {
            const button = form.querySelector('.delete-user-btn');
            const userId = button.dataset.userId;
            
            const deleteFunction = function() {
                form.submit();
                return true;
            };
            
            return deleteProtection.handleDeleteClick(button, deleteFunction);
        }

        // Table configs
        document.getElementById('add-table-config').addEventListener('click', function() {
            const list = document.getElementById('table-images-list');
            const items = list.querySelectorAll('.table-config-item');
            const nextNumber = items.length + 1;
            
            // Determine table type for the new number
            const smallNumbers = document.getElementById('table_type_small_numbers').value.split(',').map(n => parseInt(n.trim())).filter(n => !isNaN(n));
            const bigBackNumbers = document.getElementById('table_type_big_back_numbers').value.split(',').map(n => parseInt(n.trim())).filter(n => !isNaN(n));
            const bigFrontNumbers = document.getElementById('table_type_big_front_numbers').value.split(',').map(n => parseInt(n.trim())).filter(n => !isNaN(n));
            
            let typeLabel = '<span class="bg-gray-100 text-gray-800 px-2 py-1 rounded">មិនស្គាល់</span>';
            if (smallNumbers.includes(nextNumber)) {
                typeLabel = '<span class="bg-blue-100 text-blue-800 px-2 py-1 rounded">តូច</span>';
            } else if (bigBackNumbers.includes(nextNumber)) {
                typeLabel = '<span class="bg-green-100 text-green-800 px-2 py-1 rounded">ធំក្រោយ</span>';
            } else if (bigFrontNumbers.includes(nextNumber)) {
                typeLabel = '<span class="bg-purple-100 text-purple-800 px-2 py-1 rounded">ធំមុខ</span>';
            }
            
            const newItem = document.createElement('div');
            newItem.className = 'table-config-item flex items-center gap-4 p-4 border rounded-lg';
            newItem.setAttribute('data-number', nextNumber);
            newItem.innerHTML = `
                <div class="cursor-move text-gray-500">☰</div>
                <div class="w-16">
                    <label class="block text-sm font-medium text-gray-700"><?php echo addslashes(__('Number')); ?></label>
                    <input type="number" value="${nextNumber}" class="table-number w-full px-2 py-1 border rounded" readonly>
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700"><?php echo addslashes(__('Name')); ?></label>
                    <input type="text" class="table-name w-full px-2 py-1 border rounded" data-number="${nextNumber}" placeholder="Table Name">
                </div>
                <div class="text-xs text-gray-500 px-2 py-1">
                    ${typeLabel}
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
                        const newNumber = index + 1;
                        item.setAttribute('data-number', newNumber);
                        item.querySelector('.table-number').value = newNumber;
                        item.querySelector('.table-name').setAttribute('data-number', newNumber);
                    });
                }
            }
        });

        // Before form submit, collect table configs
        document.querySelector('#booking-tab form').addEventListener('submit', function(e) {
            const items = document.querySelectorAll('.table-config-item');
            items.forEach((item, index) => {
                const number = parseInt(item.getAttribute('data-number'));
                const name = item.querySelector('.table-name').value;
                
                // Create hidden inputs for name
                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = 'table_name_' + number;
                nameInput.value = name;
                this.appendChild(nameInput);
            });
        });


    // Telegram Live Preview Logic
    const telegramPreview = document.getElementById('telegram-message-preview');
    const previewType = document.getElementById('preview_type');
    const templateInputs = document.querySelectorAll('textarea[id^="telegram_template_"]');

    const sampleData = {
        booking: {
            table_name: 'Pool Table #01',
            customer_name: 'John Doe',
            phone: '012 345 678',
            booking_date: '<?php echo date('Y-m-d'); ?>',
            start_time: '14:00',
            duration: '2',
            total_price: '10.00',
            currency: 'USD'
        },
        stock: {
            product_name: 'Coca Cola',
            old_stock: '50',
            new_stock: '150',
            add_stock: '100'
        },
        sale: {
            receipt_number: 'POS-00123',
            table_name: 'Table #05',
            items: '1x Cafe Latte ($2.50)\n2x Coca Cola ($2.00)',
            total_price: '4.50',
            seller_name: 'Alice'
        },
        payment: {
            table_name: 'Table #02',
            total_price: '15.00',
            currency: 'USD'
        },
        receipt: {
            date: '<?php echo date('d-m-Y'); ?>',
            pos_sales: '71.85',
            table_sales: '10058.49',
            grand_total: '10058.49',
            cash_count: '10050.00',
            short_over: '-8.49',
            cashier: 'Alice'
        },
        shift: {
            cashier_name: 'Bob',
            total_sales: '450.00',
            duration: '08:00:25',
            net_cash: '480.00'
        }
    };

    function updatePreview() {
        const type = previewType ? previewType.value : null;
        if (!type) return;
        const textarea = document.getElementById('telegram_template_' + type);
        if (!textarea) return;
        
        let template = textarea.value;
        const data = sampleData[type];

        for (const [key, value] of Object.entries(data)) {
            template = template.replace(new RegExp('{' + key + '}', 'g'), value);
        }

        if (telegramPreview) {
            telegramPreview.innerHTML = template;
        }
    }

    if (previewType) {
        previewType.addEventListener('change', updatePreview);
    }
    templateInputs.forEach(input => {
        input.addEventListener('input', updatePreview);
    });

    // Initial update
    updatePreview();

</script>

<?php include __DIR__ . '/footer.php'; ?>