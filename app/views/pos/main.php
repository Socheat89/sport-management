<?php include __DIR__ . '/../header.php'; ?>

<?php
$exchangeRate = 4000;
if (!class_exists('Setting') && file_exists(__DIR__ . '/../models/Setting.php')) {
    require_once __DIR__ . '/../models/Setting.php';
}
if (class_exists('Setting')) {
    $settingModel = new Setting();
    $er = $settingModel->getValue('exchange_rate');
    if ($er) $exchangeRate = (int)$er;
}
?>

<?php
$shiftOpened = isset($_SESSION['pos_shift']);
$userRole = $_SESSION['user']['role'] ?? '';
$userId = $_SESSION['user']['id'] ?? '';
$userName = $_SESSION['user']['username'] ?? '';
?>

<?php $isDisplay = isset($_GET['display']); ?>

<style>
.main-content .container {
    max-width: none;
    padding: 1rem;
}
.main-content {
    margin-left: 18rem; /* w-72 is 18rem */
}
</style>

<?php if (!$shiftOpened): ?>
<div class="flex flex-col items-center justify-center min-h-screen bg-gray-100 space-y-8">
    <div class="bg-white p-8 rounded-lg shadow-lg max-w-md w-full">
        <h2 class="text-3xl font-bold mb-6 text-center"><?php echo __('Open Shift'); ?></h2>
        <form id="shift-form" action="?action=open_shift" method="post">
            <?php if ($userRole === 'pos'): ?>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Cashier'); ?></label>
                <p class="px-3 py-2 border border-gray-300 rounded-md bg-gray-100"><?php echo htmlspecialchars($userName); ?></p>
                <input type="hidden" name="cashier_id" value="<?php echo $userId; ?>">
            </div>
            <?php else: ?>
            <div class="mb-4">
                <label for="cashier-select" class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Select Cashier'); ?></label>
                <select id="cashier-select" name="cashier_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" required>
                    <option value=""><?php echo __('Choose a cashier...'); ?></option>
                    <?php foreach ($posUsers as $user): ?>
                        <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="mb-4">
                <label for="starting-cash" class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Starting Cash'); ?></label>
                <div class="flex gap-2">
                    <select id="starting-currency" name="starting_currency" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="riel">៛</option>
                        <option value="usd">$</option>
                    </select>
                    <input type="number" id="starting-cash" name="starting_cash" min="0" step="0.01" value="<?php echo $_SESSION['last_closing_cash'] ?? 0; ?>" class="flex-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" required>
                </div>
            </div>
            <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors">Open Shift</button>
        </form>
    </div>

    <?php if (!empty($closedShifts)): ?>
    <div class="bg-white p-8 rounded-lg shadow-lg max-w-4xl w-full">
        <h3 class="text-2xl font-bold mb-6 text-center text-gray-800 bg-gradient-to-r from-blue-500 to-purple-600 bg-clip-text text-transparent">Today's Closed Shifts</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($closedShifts as $shift): ?>
                <?php if ($userRole === 'pos' && $shift['cashier_id'] != $userId) continue; // Show only own shift for POS users ?>
                <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200 hover:shadow-xl transition-all duration-300 hover:border-blue-300">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-r from-green-400 to-blue-500 rounded-full flex items-center justify-center text-white font-bold text-lg mr-4">
                            <?php echo substr(htmlspecialchars($shift['cashier_name']), 0, 1); ?>
                        </div>
                        <h4 class="text-xl font-semibold text-gray-800"><?php echo htmlspecialchars($shift['cashier_name']); ?></h4>
                    </div>
                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600 font-medium">Total Sales:</span>
                            <span class="text-green-600 font-bold text-lg">៛ <?php echo number_format(floor(($shift['total_sales'] * $exchangeRate) / 100) * 100, 0); ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 text-sm">Duration:</span>
                            <span class="text-gray-700 font-medium"><?php echo floor($shift['duration_seconds'] / 60); ?> minutes</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-500 text-sm">Closed by:</span>
                            <span class="text-gray-700 font-medium"><?php echo htmlspecialchars($shift['closed_by'] ?? 'N/A'); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php else: ?>

<div class="flex items-center justify-between mb-8" <?php echo $isDisplay ? 'style="display: none;"' : ''; ?>>
    <h1 class="text-4xl font-bold text-gray-900"><?php echo __('POS - Point of Sale'); ?></h1>
    <div class="flex gap-4">
        <?php if ($shiftOpened): ?>
        <div class="text-sm text-gray-600">
            វេន: <?php echo htmlspecialchars($_SESSION['pos_shift']['cashier_name']); ?> | សាច់ប្រាក់ចាប់ផ្តើម: <?php echo ($_SESSION['pos_shift']['starting_currency'] === 'usd' ? '$' : '៛'); ?> <?php echo number_format($_SESSION['pos_shift']['starting_cash'], $_SESSION['pos_shift']['starting_currency'] === 'usd' ? 2 : 0); ?> | ពេលវេលាចំណាយ: <span id="shift-timer">00:00:00</span>
        </div>
        <button onclick="closeShift()" class="inline-block bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition-all duration-300 shadow-md hover:shadow-lg flex items-center">
            <svg class="w-5 h-5 mr-2 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <?php echo __('Close Shift'); ?>
        </button>
        <?php endif; ?>
        <div class="relative">
            <button id="dropdown-btn" class="inline-block bg-gradient-to-r from-pink-500 to-pink-600 text-white px-4 py-3 rounded-lg hover:from-pink-600 hover:to-pink-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg flex items-center">
                <img src="https://cdn-icons-png.flaticon.com/512/9195/9195918.png" class="w-6 h-6" alt="Icon">
                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="dropdown-menu" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-2xl border border-gray-200 z-10 overflow-hidden">
                <a href="?action=pos&display=1" target="_blank" class="flex items-center px-4 py-4 text-sm text-gray-700 hover:bg-pink-50 hover:text-pink-600 transition-colors border-b border-gray-100">
                    <svg class="w-6 h-6 mr-3 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                    </svg>
                    <div>
                        <div class="font-medium"><?php echo __('Open Display Window'); ?></div>
                        <div class="text-xs text-gray-500"><?php echo __('Opens in new tab'); ?></div>
                    </div>
                </a>
                <a href="?action=dashboard" class="flex items-center px-4 py-4 text-sm text-gray-700 hover:bg-gray-50 hover:text-gray-600 transition-colors">
                    <svg class="w-6 h-6 mr-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v2H8V5z"></path>
                    </svg>
                    <div>
                        <div class="font-medium"><?php echo __('Back to Dashboard'); ?></div>
                        <div class="text-xs text-gray-500"><?php echo __('Return to main page'); ?></div>
                    </div>
                </a>
                <a href="#" onclick="openQRUpload()" class="flex items-center px-4 py-4 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors rounded-b-lg">
                    <svg class="w-6 h-6 mr-3 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    <div>
                        <div class="font-medium"><?php echo __('Upload QR Codes'); ?></div>
                        <div class="text-xs text-gray-500"><?php echo __('Add payment QR codes'); ?></div>
                    </div>
                </a>
            </div>
        </div>
    </div>
    
</div>

<div class="grid grid-cols-1 <?php echo $isDisplay ? '' : 'lg:grid-cols-2'; ?> gap-8">
    <!-- Left: Product selection -->
    <div class="bg-white p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300" style="<?php echo $isDisplay ? 'display: none;' : ''; ?>">
        <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Products'); ?></h2>

        <div class="mb-4">
            <div class="flex justify-between items-center mb-4">
                <div class="flex items-center gap-2">
                    <label for="product-search" class="text-sm font-medium text-gray-700"><?php echo __('Search:'); ?></label>
                    <input type="text" id="product-search" placeholder="ស្វែងរកផលិតផល..." class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    <button id="search-btn" class="px-3 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors">
                        <i class="fas fa-search"></i>
                    </button>
                    <button id="clear-search" class="px-3 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <label for="size-select" class="text-sm font-medium text-gray-700"><?php echo __('Card Size:'); ?></label>
                    <select id="size-select" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="small"><?php echo __('Small'); ?></option>
                        <option value="medium"><?php echo __('Medium'); ?></option>
                        <option value="large"><?php echo __('Large'); ?></option>
                    </select>
                    <i class="fas fa-th text-gray-500"></i>
                </div>
            </div>
            <div class="flex gap-2 overflow-x-auto pb-2 max-w-full">
                    <button class="category-filter px-4 py-2 bg-blue-500 text-white rounded whitespace-nowrap" data-category="all"><?php echo __('All'); ?></button>
                <?php foreach ($categories as $category): ?>
                    <button class="category-filter px-4 py-2 bg-gray-300 text-gray-700 rounded whitespace-nowrap" data-category="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></button>
                <?php endforeach; ?>
            </div>
            <!-- Divider to separate category buttons from products -->
            <div class="mt-4 mb-6 border-b border-gray-200"></div>
        </div>

        <div id="products-grid" class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 mb-6 max-h-96 overflow-y-auto mt-4">
            <?php foreach ($products as $product): ?>
                <?php
                    $imgSrc = '';
                    if (!empty($product['image_data'])) {
                        $mime = $product['mime_type'] ?? 'image/png';
                        $imgSrc = 'data:' . $mime . ';base64,' . base64_encode($product['image_data']);
                    } elseif (!empty($product['image'])) {
                        $imgSrc = htmlspecialchars($product['image']);
                    }
                ?>
                <div class="product-card bg-white border border-gray-200 rounded-xl p-4 flex flex-col items-center text-center cursor-pointer   hover:shadow-2xl transition-all duration-300 relative overflow-hidden group" data-id="<?= $product['id'] ?>" data-price="<?= number_format($product['price'],2,'.','') ?>" data-stock="<?= intval($product['stock']) ?>" data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES) ?>" data-category="<?= $product['category_id'] ?? '' ?>">
                    <?php if ($imgSrc): ?>
                        <div class="w-24 h-24 bg-gray-50 rounded-lg overflow-hidden mb-3 shadow-lg group-hover:shadow-xl transition-shadow">
                            <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full object-cover">
                        </div>
                    <?php else: ?>
                        <div class="w-24 h-24 bg-gradient-to-br from-gray-100 to-gray-200 rounded-lg mb-3 flex items-center justify-center text-gray-400 group-hover:from-gray-200 group-hover:to-gray-300 transition-colors">No Image</div>
                    <?php endif; ?>
                    <div class="font-semibold text-base text-gray-800 mb-1 group-hover:text-gray-900 transition-colors border-b-2 border-gray-300 pb-1"><?= htmlspecialchars($product['name']) ?></div>
                    <div class="mb-3"></div>
                        <span class="inline-block bg-gray-100 text-gray-700 px-2 py-1 rounded-full text-xs font-medium"><?php echo __('Stock:'); ?> <span class="font-bold <?php 
                        $stock = intval($product['stock']);
                        if ($stock > 10) echo 'text-green-600';
                        elseif ($stock > 0) echo 'text-yellow-600';
                        else echo 'text-red-600';
                    ?>"><?php echo $stock; ?></span></span>
                    <div class="absolute top-2 right-2 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white text-xs font-semibold px-2 py-1 rounded-full shadow-lg">៛ <?= number_format( round($product['price'] * (float)($exchangeRate ?? ($_SESSION['exchange_rate'] ?? 4000)) / 100) * 100 , 0) ?></div>
                    <div class="mt-2 flex items-center gap-2">
                        <button type="button" class="card-qty-decrease px-2 py-1 bg-gray-100 rounded-full text-xs hover:bg-gray-200 transition-colors font-medium">-</button>
                        <input type="number" min="1" value="1" class="card-qty w-12 text-center border rounded px-1 py-1 focus:ring-2 focus:ring-indigo-300 focus:border-transparent text-xs" />
                        <button type="button" class="card-qty-increase px-2 py-1 bg-gray-100 rounded-full text-xs hover:bg-gray-200 transition-colors font-medium">+</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-4 text-center">
                <button onclick="openCalculator()" class="inline-block bg-gradient-to-r from-blue-500 to-blue-600 text-white px-4 py-2 rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">
                <i class="fa-solid fa-calculator mr-2"></i><?php echo __('Calculator'); ?>
            </button>
        </div>
    </div>

    <!-- Right: Total & Pay -->
    <div class="<?php echo $isDisplay ? 'fixed inset-0 z-50 bg-gray-900 text-white flex' : 'bg-white p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300 sticky top-8'; ?>" id="pos-total-panel">
        <?php if ($isDisplay): ?>
        <div class="flex-1 mr-4 bg-gray-800 p-6 rounded-lg shadow-lg">
            <h3 class="text-xl font-bold mb-4 text-center text-white"><?php echo __('Scan QR to Pay'); ?></h3>
            <div class="text-center">
                <?php
                $qrs = [];
                if (class_exists('Setting')) {
                    $settingModel = new Setting();
                    $qrs = $settingModel->getQRs();
                }
                if (!empty($qrs)): ?>
                    <div class="flex flex-row flex-wrap gap-4 justify-center items-center">
                        <?php foreach ($qrs as $qr): ?>
                            <div class="bg-gray-700 p-4 rounded-lg flex flex-col items-center gap-2 text-center">
                                <?php if (!empty($qr['name'])): ?>
                                    <div class="text-white font-semibold"><?php echo htmlspecialchars($qr['name']); ?></div>
                                <?php endif; ?>
                                <img src="data:<?php echo htmlspecialchars($qr['mime'] ?? 'image/png'); ?>;base64,<?php echo base64_encode($qr['data']); ?>" alt="Payment QR Code" class="max-w-xs w-auto h-auto rounded" style="max-width:210px;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-300"><?php echo __('No QR codes configured.'); ?></p>
                <?php endif; ?>

                <!-- Poster Slider -->
                <div id="poster-slider" class="mt-6 w-full overflow-hidden rounded-lg">
                    <?php
                    $posters = [];
                    if (class_exists('Setting')) {
                        $posters = $settingModel->getPosters();
                    }
                    if (!empty($posters)): ?>
                        <div class="poster-slides flex transition-transform duration-500 ease-in-out" id="poster-slides">
                            <?php foreach ($posters as $poster): ?>
                                <div class="poster-slide flex-shrink-0 w-full">
                                    <img src="data:<?php echo htmlspecialchars($poster['mime'] ?? 'image/png'); ?>;base64,<?php echo base64_encode($poster['data']); ?>" alt="<?php echo htmlspecialchars($poster['name'] ?? 'Poster'); ?>" class="w-full h-48 object-cover rounded-lg">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="flex justify-center mt-2">
                            <?php for ($i = 0; $i < count($posters); $i++): ?>
                                <button class="poster-dot w-3 h-3 rounded-full bg-gray-500 mx-1 focus:outline-none" data-slide="<?php echo $i; ?>"></button>
                            <?php endfor; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-300 text-center"><?php echo __('No posters configured.'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="flex-1 ml-4">
            <div class="text-center py-4 bg-gray-800 text-2xl font-bold text-white mb-4 rounded-lg">Cart</div>
        <?php else: ?>
        <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Cart'); ?></h2>
        <?php endif; ?>
        <div class="<?php echo $isDisplay ? 'flex-1 overflow-y-auto mb-6' : 'mb-6'; ?>">
            <div id="pos-cart" class="space-y-2 <?php echo $isDisplay ? '' : 'max-h-64 overflow-y-auto'; ?>">
                <p class="text-sm text-gray-500">Cart is empty.</p>
            </div>
        </div>
        <?php if (!$isDisplay): ?>
        <div class="mt-8">
            <h3 class="text-xl font-bold mb-4 text-gray-800"><?php echo __('Total Items'); ?></h3>
            <div class="mb-6 text-right">
                <div class="text-lg text-gray-600">Items: <span id="pos-total-items">0</span></div>
                <div class="text-4xl font-bold text-gray-900">៛ <span id="pos-total-amount-riel">0</span></div>
            </div>
        </div>
        <?php else: ?>
        <div class="text-center py-4 bg-gray-800">
            <div class="text-4xl font-bold text-white mb-2">Total</div>
            <div class="text-4xl font-bold text-white">៛ <span id="pos-total-amount-riel">0</span></div>
        </div>
        <?php endif; ?>

        <div class="space-y-4" <?php echo $isDisplay ? 'style="display: none;"' : ''; ?>>
            <button id="pos-pay-btn" class="w-full text-white px-4 py-2 rounded-xl shadow-lg bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 transition-all duration-300 font-semibold text-base">PAY</button>
            <button id="pos-clear-btn" class="w-full bg-gradient-to-r from-gray-500 to-gray-600 text-white px-4 py-2 rounded-xl hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-semibold text-base shadow-md hover:shadow-lg">Clear Cart</button>
        </div>

        <div class="mt-8" <?php echo $isDisplay ? 'style="display: none;"' : ''; ?>>
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800 cursor-pointer hover:text-gray-600 transition-colors" onclick="toggleTransactions()"><?php echo __('Recent Transactions'); ?></h3>
                <button onclick="toggleTransactions()" class="text-gray-600 hover:text-gray-800 transition-colors">
                    <i class="fas fa-chevron-down" id="transactions-icon"></i>
                </button>
            </div>
            <div id="transactions-list" class="hidden">
                <?php if (empty($transactions)): ?>
                    <p class="text-gray-500 text-sm">No transactions yet.</p>
                <?php else: ?>
                    <ul class="space-y-2 text-sm">
                    <?php foreach ($transactions as $transaction): ?>
                        <li class="p-3 border rounded-md flex justify-between items-center bg-gray-50">
                            <div>
                                <div class="text-gray-600 font-medium">Date: <?php echo date('d-m-Y g:i A', strtotime($transaction['date'])); ?></div>
                                <div>Product: <?php echo htmlspecialchars($transaction['product_name'] ?? 'Unknown'); ?> (ID: <?php echo $transaction['product_id']; ?>) — Qty: <?php echo $transaction['quantity']; ?> — ៛ <?php echo number_format( round($transaction['price'] * (float)($exchangeRate ?? ($_SESSION['exchange_rate'] ?? 4000)) / 100) * 100 , 0); ?> — Seller: <?php echo htmlspecialchars(isset($transaction['seller_name']) ? $transaction['seller_name'] : 'N/A'); ?></div>
                            </div>
                            <button class="return-btn bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm font-medium transition-colors" data-id="<?php echo $transaction['id']; ?>" data-product-id="<?php echo $transaction['product_id']; ?>" data-qty="<?php echo $transaction['quantity']; ?>">Return</button>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="payment-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50">
    <div class="bg-white p-8 w-full h-full overflow-y-auto">
        <div id="payment-content"></div>
        <div class="flex justify-end gap-4 mt-6">
            <button id="payment-confirm-btn" class="bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 shadow-md hover:shadow-lg">បង់ប្រាក់</button>
            <button id="payment-cancel-btn" class="bg-gradient-to-r from-gray-500 to-gray-600 hover:from-gray-600 hover:to-gray-700 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 shadow-md hover:shadow-lg">បោះបង់</button>
        </div>
    </div>
</div>

<!-- QR Code Modal -->
<div id="qr-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white p-6 rounded-lg mx-auto max-w-md w-full text-center">
        <h2 class="text-xl font-bold mb-4"><?php echo __('Scan QR Code to Pay'); ?></h2>
        <div id="qr-code-display" class="mb-4">
            <?php
            $qrs = [];
            if (class_exists('Setting')) {
                $settingModel = new Setting();
                $qrs = $settingModel->getQRs();
            }
            if (!empty($qrs)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($qrs as $qr): ?>
                        <div class="flex items-center gap-4">
                            <?php if (!empty($qr['name'])): ?>
                                <div class="font-semibold flex-shrink-0"><?php echo htmlspecialchars($qr['name']); ?></div>
                            <?php endif; ?>
                            <img src="data:<?php echo htmlspecialchars($qr['mime'] ?? 'image/png'); ?>;base64,<?php echo base64_encode($qr['data']); ?>" alt="Payment QR Code" class="flex-1 max-w-full max-h-64 rounded-lg shadow-md">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-500">No QR codes configured.</p>
            <?php endif; ?>
        </div>
        <div class="flex justify-end gap-4 mt-4">
            <button id="qr-confirm-btn" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Pay'); ?></button>
            <button id="qr-cancel-btn" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Cancel'); ?></button>
        </div>
    </div>
</div>

<!-- QR Upload Modal -->
<div id="qr-upload-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white p-6 rounded-lg mx-auto max-w-md w-full">
        <h2 class="text-xl font-bold mb-4 text-center"><?php echo __('Upload QR Codes'); ?></h2>
        <form id="qr-upload-form" enctype="multipart/form-data">
            <div class="mb-4">
                <label for="qr-files" class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Select QR Code Images'); ?></label>
                <input type="file" id="qr-files" name="qr_files[]" multiple accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div class="flex justify-end gap-4">
                <button type="button" id="qr-upload-cancel" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Cancel'); ?></button>
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Upload'); ?></button>
            </div>
        </form>
    </div>
</div>
<div id="calculator-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white p-6 rounded-lg mx-auto max-w-sm w-full">
        <h2 class="text-xl font-bold mb-4 text-center"><?php echo __('Calculator'); ?></h2>
        <div class="mb-4">
            <input type="text" id="calc-display" class="w-full text-right text-2xl p-2 border rounded" readonly>
        </div>
        <div class="grid grid-cols-4 gap-2">
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="7">7</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="8">8</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="9">9</button>
            <button class="calc-btn bg-red-200 hover:bg-red-300 p-4 rounded text-lg font-semibold" data-value="÷">÷</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="4">4</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="5">5</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="6">6</button>
            <button class="calc-btn bg-red-200 hover:bg-red-300 p-4 rounded text-lg font-semibold" data-value="×">×</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="1">1</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="2">2</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="3">3</button>
            <button class="calc-btn bg-red-200 hover:bg-red-300 p-4 rounded text-lg font-semibold" data-value="-">-</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value="0">0</button>
            <button class="calc-btn bg-gray-200 hover:bg-gray-300 p-4 rounded text-lg font-semibold" data-value=".">.</button>
            <button id="calc-equals" class="bg-green-500 hover:bg-green-600 p-4 rounded text-lg font-semibold text-white">=</button>
            <button class="calc-btn bg-red-200 hover:bg-red-300 p-4 rounded text-lg font-semibold" data-value="+">+</button>
            <button id="calc-clear" class="bg-yellow-500 hover:bg-yellow-600 p-4 rounded text-lg font-semibold text-white col-span-2"><?php echo __('Clear'); ?></button>
            <button id="calc-close" class="bg-gray-500 hover:bg-gray-600 p-4 rounded text-lg font-semibold text-white"><?php echo __('Close'); ?></button>
        </div>
    </div>
</div>


<!-- Close Shift Modal -->
<div id="close-shift-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white p-6 rounded-lg mx-auto max-w-lg w-full">
        <h2 class="text-2xl font-bold mb-4 text-center"><?php echo __('Shift Summary'); ?></h2>
        <div id="shift-summary-content"></div>
        <div class="flex justify-end gap-4 mt-4">
            <button id="close-shift-confirm" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Close Shift'); ?></button>
            <button id="close-shift-cancel" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Cancel'); ?></button>
        </div>
    </div>
</div>

<!-- Toast Notifications -->
<div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

<?php endif; ?>

<?php $currentTime = date('d-m-Y g:i A'); ?>

<?php $openedAtTimestamp = $shiftOpened ? $_SESSION['pos_shift']['opened_at_timestamp'] : null; ?>

<?php if ($shiftOpened && !isset($_SESSION['pos_shift']['opened_at_timestamp'])) {
    $timestamp = strtotime($_SESSION['pos_shift']['opened_at']);
    if ($timestamp <= 0) {
        $timestamp = time();
    }
    $_SESSION['pos_shift']['opened_at_timestamp'] = $timestamp;
    $openedAtTimestamp = $timestamp;
} ?>

<script>

var shiftOpened;

        // Translation variables
        var cartEmptyText = '<?php echo addslashes(__("Cart is empty.")); ?>';
        var noProductsFoundText = '<?php echo addslashes(__("No products found matching your search criteria.")); ?>';
        var outOfStockText = '<?php echo addslashes(__("Out of stock!")); ?>';
        var stockLimitText = '<?php echo addslashes(__("Stock limit reached. Added max available.")); ?>';
        var adjustedStockText = '<?php echo addslashes(__("Adjusted to available stock.")); ?>';
        var noStockText = '<?php echo addslashes(__("No stock available")); ?>';
        var partialIncreaseText = '<?php echo addslashes(__("Partial increase due to stock limit.")); ?>';
        var paymentSuccessfulText = '<?php echo addslashes(__("Payment successful")); ?>';
        var paymentFailedText = '<?php echo addslashes(__("Payment failed")); ?>';
        var requestFailedText = '<?php echo addslashes(__("Request failed")); ?>';
        var shiftOpenedText = '<?php echo addslashes(__("Shift opened successfully")); ?>';
        var failedOpenShiftText = '<?php echo addslashes(__("Failed to open shift: ")); ?>';
        var failedGetSummaryText = '<?php echo addslashes(__("Failed to get summary")); ?>';
        var itemReturnedText = '<?php echo addslashes(__("Item returned successfully")); ?>';
        var returnFailedText = '<?php echo addslashes(__("Return failed")); ?>';
        var confirmReturnText = '<?php echo addslashes(__("Are you sure you want to return this item? Stock will be restored.")); ?>';
        var receiptTitleText = '<?php echo addslashes(__("Point of Sale Receipt")); ?>';
        var itemsPurchasedText = '<?php echo addslashes(__("Items Purchased:")); ?>';
        var totalText = '<?php echo addslashes(__("Total:")); ?>';
        var thankYouText = '<?php echo addslashes(__("Thank you for your purchase!")); ?>';
        var comeAgainText = '<?php echo addslashes(__("Please come again")); ?>';
        var errorText = '<?php echo addslashes(__("Error")); ?>';
        var startingCashText = '<?php echo addslashes("សាច់ប្រាក់ចាប់ផ្តើម:"); ?>';
        var totalSalesText = '<?php echo addslashes(__("Total Sales:")); ?>';
        var totalSpentText = '<?php echo addslashes("ចំណាយសរុប:"); ?>';
        var netCashText = '<?php echo addslashes("សាច់ប្រាក់សុទ្ធ:"); ?>';
        var transactionsText = '<?php echo addslashes("ប្រតិបត្តិការ"); ?>';
        var shiftClosedText = '<?php echo addslashes(__("Shift closed successfully")); ?>';
        var failedCloseShiftText = '<?php echo addslashes(__("Failed to close shift: ")); ?>';


        (function(){
        var isDisplay = <?php echo $isDisplay ? 'true' : 'false'; ?>;
        shiftOpened = <?php echo $shiftOpened ? 'true' : 'false'; ?>;
        if (!shiftOpened) return;
        window.EXCHANGE_RATE = <?php echo $exchangeRate; ?>;
        var products = {};
        document.querySelectorAll('.product-card').forEach(function(card){
            var id = card.getAttribute('data-id');
            var imgEl = card.querySelector('img');
            var imgSrc = imgEl ? imgEl.getAttribute('src') : null;
            products[id] = {
                id: id,
                name: card.getAttribute('data-name') || card.querySelector('.font-medium')?.textContent || 'Product',
                price: parseFloat(card.getAttribute('data-price') || '0'),
                stock: parseInt(card.getAttribute('data-stock') || '0', 10),
                card: card,
                img: imgSrc
            };
        });

        var cart = [];
        var startingCashText = '<?php echo addslashes("សាច់ប្រាក់ចាប់ផ្តើម:"); ?>';
        var totalSalesText = '<?php echo addslashes("ការលក់សរុប:"); ?>';
        var totalSpentText = '<?php echo addslashes("ចំណាយសរុប:"); ?>';

        function renderCart(){
            var container = document.getElementById('pos-cart');
            container.innerHTML = '';
            if (cart.length === 0) {
                container.innerHTML = '<p class="' + (isDisplay ? 'text-2xl text-gray-300' : 'text-sm text-gray-500') + '">' + cartEmptyText + '</p>';
            } else {
                cart.forEach(function(item, idx){
                    var discountedPrice = item.price * (1 - (item.discount || 0) / 100);
                    var el = document.createElement('div');
                    el.className = (isDisplay ? 'p-4 flex items-center justify-between gap-4 border-b border-gray-600 bg-gray-800 text-white' : 'p-4 bg-gray-50 border border-gray-200 rounded-xl flex items-center justify-between gap-4 hover:bg-gray-100 transition-colors duration-200');
                    var imgHtml = '';
                    if (products[item.id] && products[item.id].img) {
                        imgHtml = '<img src="'+products[item.id].img+'" class="' + (isDisplay ? 'w-16 h-16' : 'w-16 h-16') + ' object-cover rounded-lg'+'" />';
                    } else {
                        imgHtml = '<div class="' + (isDisplay ? 'w-16 h-16' : 'w-16 h-16') + ' bg-gray-200 rounded-lg flex items-center justify-center text-gray-400">No</div>';
                    }
                    el.innerHTML = '<div class="flex items-center gap-4">'+imgHtml+'<div><div class="' + (isDisplay ? 'font-semibold text-2xl text-white' : 'font-semibold text-lg text-gray-800') + '">'+item.name+'</div><div class="' + (isDisplay ? 'text-lg text-gray-300' : 'text-sm text-gray-500') + '">Qty: '+item.qty + (item.discount > 0 ? ' (' + item.discount + '% off)' : '') + '</div></div></div><div class="text-right"><div class="' + (isDisplay ? 'font-bold text-3xl text-white' : 'font-bold text-xl text-gray-900') + '">៛ '+Math.round(((discountedPrice * item.qty) * window.EXCHANGE_RATE) / 100) * 100+'</div><button data-idx="'+idx+'" class="' + (isDisplay ? 'hidden' : 'pos-remove mt-3 text-sm text-red-600 hover:text-red-800 transition-colors font-medium') + '">Remove</button></div>';
                    container.appendChild(el);
                });
            }
            var totals = updateTotals();
            if (!isDisplay) {
                localStorage.setItem('pos-cart', JSON.stringify(cart));
            }
            if (isDisplay && cart.length > 0) {
                // Total is shown in the fixed panel below
            }
        }

        function updateTotals(){
            var totalItems = 0; var totalAmount = 0;
            cart.forEach(function(i){ totalItems += i.qty; totalAmount += i.qty * i.price * (1 - (i.discount || 0)/100); });
            var itemsEl = document.getElementById('pos-total-items');
            if (itemsEl) itemsEl.textContent = totalItems;
            var amountEl = document.getElementById('pos-total-amount-riel');
            if (amountEl) amountEl.textContent = Math.round((totalAmount * window.EXCHANGE_RATE) / 100) * 100;
            return {totalItems: totalItems, totalAmount: Math.round((totalAmount * window.EXCHANGE_RATE) / 100) * 100};
        }

        var selectedProductId = null;

        // helper: update stock display on a card and disable + when out of stock
        function refreshCardStock(pid){
            var p = products[pid];
            if (!p) return;
            var card = p.card;
            var stockEl = card.querySelector('span.font-bold');
            if (stockEl) stockEl.textContent = p.stock;
            var stockSpan = card.querySelector('span.font-bold');
            if (stockSpan) {
                stockSpan.classList.remove('text-green-600', 'text-yellow-600', 'text-red-600');
                if (p.stock > 10) stockSpan.classList.add('text-green-600');
                else if (p.stock > 0) stockSpan.classList.add('text-yellow-600');
                else stockSpan.classList.add('text-red-600');
            }
            var incBtn = card.querySelector('.card-qty-increase');
            if (incBtn) {
                if (p.stock <= 0) { incBtn.disabled = true; incBtn.classList.add('opacity-50','cursor-not-allowed'); }
                else { incBtn.disabled = false; incBtn.classList.remove('opacity-50','cursor-not-allowed'); }
            }
            // visually mark out of stock
            if (p.stock <= 0) {
                card.classList.add('opacity-60');
                card.setAttribute('data-out', '1');
            } else {
                card.classList.remove('opacity-60');
                card.removeAttribute('data-out');
            }
        }

        // handle clicking product cards: select and add to cart using per-card quantity
        document.querySelectorAll('.product-card').forEach(function(card){
            card.addEventListener('click', function(e){
                // ignore clicks that come from the card's quantity controls or input
                if (e.target.closest('.card-qty-decrease') || e.target.closest('.card-qty-increase') || e.target.closest('.card-qty')) return;
                var pid = card.getAttribute('data-id');
                // if out of stock, show warning, but still allow adding
                if (products[pid] && products[pid].stock <= 0) { 
                    showToast(outOfStockText, 'warning'); 
                }
                // clear selection highlight
                document.querySelectorAll('.product-card').forEach(function(c){ c.classList.remove('ring-2','ring-indigo-300'); });
                card.classList.add('ring-2','ring-indigo-300');
                selectedProductId = pid;
                // read quantity from this card's quantity input
                var qtyEl = card.querySelector('.card-qty');
                var qty = 1;
                if (qtyEl) qty = Math.max(1, parseInt(qtyEl.value || '1', 10));
                // enforce stock
                var available = products[pid].stock;
                if (qty > available) {
                    showToast(stockLimitText, 'warning');
                    qty = available;
                }
                if (qty <= 0) return;
                var price = parseFloat(card.getAttribute('data-price') || '0') || products[pid].price || 0;
                // add to cart (merge if exists)
                var found = cart.find(function(c){ return c.id == pid; });
                if (found) { found.qty += qty; found.price = price; }
                else { cart.push({id: pid, name: products[pid].name, qty: qty, price: price, discount: 0}); }
                // decrement product stock and refresh card
                products[pid].stock = Math.max(0, products[pid].stock - qty);
                refreshCardStock(pid);
                renderCart();
                // scroll/highlight total panel
                var totalPanel = document.getElementById('pos-total-panel');
                if (totalPanel) {
                    totalPanel.scrollIntoView({behavior: 'smooth', block: 'center'});
                    totalPanel.classList.add('ring-2','ring-indigo-200');
                    setTimeout(function(){ totalPanel.classList.remove('ring-2','ring-indigo-200'); }, 1200);
                }
            });
        });

        // per-card quantity +/- handling (delegated). Stop propagation so +/- clicks don't trigger card click (which adds to cart).
        document.addEventListener('click', function(e){
            var dec = e.target.closest('.card-qty-decrease');
            if (dec) {
                e.stopPropagation();
                var card = dec.closest('.product-card');
                if (!card) return;
                var input = card.querySelector('.card-qty');
                    if (input) {
                    var cur = parseInt(input.value || '1',10) - 1;
                    var newVal = Math.max(1, isNaN(cur) ? 1 : cur);
                    var pid = card.getAttribute('data-id');
                    // if in cart, compute delta and restore stock
                    var found = cart.find(function(c){ return c.id == pid; });
                    if (found) {
                        var delta = newVal - found.qty; // negative when decreasing
                        found.qty = newVal;
                        // if decreased, return stock; if increased, consume stock if available
                        if (delta < 0) { products[pid].stock = Math.min(products[pid].stock + Math.abs(delta), Number(card.getAttribute('data-stock')) ); }
                        else if (delta > 0) {
                            var take = Math.min(delta, products[pid].stock);
                            found.qty = found.qty - (delta - take); // reduce to available if needed
                            products[pid].stock = Math.max(0, products[pid].stock - take);
                            if (delta > take) showToast(adjustedStockText, 'warning');
                        }
                        refreshCardStock(pid);
                        renderCart();
                        input.value = found.qty; // maybe adjusted
                    } else {
                        input.value = newVal;
                    }
                }
                return;
            }
            var inc = e.target.closest('.card-qty-increase');
            if (inc) {
                e.stopPropagation();
                var card = inc.closest('.product-card');
                if (!card) return;
                var input = card.querySelector('.card-qty');
                if (input) {
                    var cur = parseInt(input.value || '1',10) + 1;
                    var newVal = Math.max(1, isNaN(cur) ? 1 : cur);
                    var pid = card.getAttribute('data-id');
                    // if product has stock, allow increase
                    if (products[pid].stock <= 0) { showToast(noStockText, 'warning'); return; }
                    var found = cart.find(function(c){ return c.id == pid; });
                    if (found) {
                        var delta = newVal - found.qty;
                        var take = Math.min(delta, products[pid].stock);
                        found.qty = found.qty + take;
                        products[pid].stock = Math.max(0, products[pid].stock - take);
                        if (take < delta) showToast(partialIncreaseText, 'warning');
                        input.value = found.qty;
                        refreshCardStock(pid);
                        renderCart();
                    } else {
                        input.value = newVal;
                    }
                }
                return;
            }
        });

        // also listen for manual input changes on the quantity input to sync cart
        document.addEventListener('input', function(e){
            if (e.target && e.target.matches && e.target.matches('.card-qty')) {
                e.stopPropagation();
                var input = e.target;
                var newVal = Math.max(1, parseInt(input.value || '1',10) || 1);
                input.value = newVal;
                var card = input.closest('.product-card');
                if (!card) return;
                var pid = card.getAttribute('data-id');
                var found = cart.find(function(c){ return c.id == pid; });
                if (found) { found.qty = newVal; renderCart(); }
            }
        });

        document.addEventListener('click', function(e){
            var r = e.target.closest('.pos-remove');
            if (r) {
                var idx = parseInt(r.getAttribute('data-idx'),10);
                if (!isNaN(idx)) {
                    // restore stock for removed item
                    var item = cart[idx];
                    if (item && products[item.id]) {
                        products[item.id].stock = Math.min(products[item.id].stock + item.qty, Number(products[item.id].card.getAttribute('data-stock')) );
                        refreshCardStock(item.id);
                    }
                    cart.splice(idx,1);
                    renderCart();
                }
            }
        });

        var posClearBtn = document.getElementById('pos-clear-btn');
        if (posClearBtn) posClearBtn.addEventListener('click', function(){ 
            // Restore stock for all items in cart
            cart.forEach(function(item){
                if (products[item.id]) {
                    products[item.id].stock = Math.min(products[item.id].stock + item.qty, Number(products[item.id].card.getAttribute('data-stock')));
                    refreshCardStock(item.id);
                }
            });
            cart = []; 
            renderCart(); 
        });

        var posPayBtn = document.getElementById('pos-pay-btn');
        if (posPayBtn) posPayBtn.addEventListener('click', function(){
            if (cart.length === 0) { showToast(cartEmptyText, 'warning'); return; }
            // Show payment modal
            showPaymentModal();
        });

        function showReceiptModal() {
            var modal = document.getElementById('receipt-modal');
            var content = document.getElementById('receipt-content');
            var dateStr = '<?php echo addslashes($currentTime); ?>';
            var storeName = '<?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management'); ?>';
            var cashierName = '<?php echo htmlspecialchars($_SESSION['pos_shift']['cashier_name'] ?? 'N/A'); ?>';
            var logoHtml = '<?php 
                $imgSrc = null;
                if (class_exists('Setting')) {
                    $settingModel = new Setting();
                    $logo = $settingModel->getLogo();
                    if ($logo && !empty($logo['data'])) {
                        $imgSrc = 'data:' . ($logo['mime'] ?? 'image/png') . ';base64,' . base64_encode($logo['data']);
                    }
                }
                if ($imgSrc) {
                    echo '<img src="' . htmlspecialchars($imgSrc) . '" alt="Logo" class="w-12 h-12 mx-auto mb-2">';
                } else {
                    echo '<i class="fas fa-futbol text-2xl text-center mb-2"></i>';
                }
            ?>';
            content.innerHTML = `
                <div class="text-center border-b border-gray-300 pb-2 mb-2">
                    ${logoHtml}
                    <h1 class="text-lg font-bold">${storeName}</h1>
                    <p class="text-xs text-gray-600">${receiptTitleText}</p>
                    <p class="text-xs text-gray-600">Cashier: ${cashierName}</p>
                    <p class="text-xs text-gray-600">Date: ${dateStr}</p>
                </div>
                <div class="mb-2">
                    <div class="flex gap-2 mb-2">
                        <select id="table-select" class="flex-1 px-2 py-1 border border-gray-300 rounded text-xs" required>
                            <option value="">Select Table</option>
                            <?php foreach ($tables as $table): ?>
                                <option value="<?php echo $table['id']; ?>"><?php echo htmlspecialchars($table['name'] . ' (' . ($table['table_number'] ?: $table['id']) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="receipt-select" class="flex-1 px-2 py-1 border border-gray-300 rounded text-xs" required>
                            <option value="">Select Receipt</option>
                            <option value="1">Receipt 1</option>
                            <option value="2">Receipt 2</option>
                            <option value="3">Receipt 3</option>
                        </select>
                    </div>
                    <h3 class="font-bold text-sm mb-1">${itemsPurchasedText}</h3>
                    <ul class="space-y-0.5 text-xs">
            `;
            cart.forEach(function(item){
                content.innerHTML += `
                    <li class="flex justify-between">
                        <span>${item.name} x ${item.qty}${item.discount > 0 ? ' (' + item.discount + '% off)' : ''}</span>
                        <span>៛ ${Math.round(((item.price * (1 - (item.discount || 0)/100) * item.qty) * window.EXCHANGE_RATE) / 100) * 100}</span>
                    </li>
                `;
            });
            content.innerHTML += `
                    </ul>
                </div>
                <div class="text-right font-bold text-sm mb-2 border-t border-gray-300 pt-1">
                    ${totalText} ៛ ${document.getElementById('pos-total-amount-riel').textContent}
                </div>
                <div class="text-center border-t border-gray-300 pt-2">
                    <p class="text-xs">${thankYouText}</p>
                    <p class="text-xs text-gray-500">${comeAgainText}</p>
                </div>
            `;
            modal.classList.remove('hidden');
        }

        function showPaymentModal() {
            var modal = document.getElementById('payment-modal');
            var content = document.getElementById('payment-content');
            var dateStr = '<?php echo addslashes($currentTime); ?>';
            var storeName = '<?php echo htmlspecialchars($_SESSION['site_name'] ?? 'Sport Management'); ?>';
            var cashierName = '<?php echo htmlspecialchars($_SESSION['pos_shift']['cashier_name'] ?? 'N/A'); ?>';
            var logoHtml = '<?php 
                $imgSrc = null;
                if (class_exists('Setting')) {
                    $settingModel = new Setting();
                    $logo = $settingModel->getLogo();
                    if ($logo && !empty($logo['data'])) {
                        $imgSrc = 'data:' . ($logo['mime'] ?? 'image/png') . ';base64,' . base64_encode($logo['data']);
                    }
                }
                if ($imgSrc) {
                    echo '<img src="' . htmlspecialchars($imgSrc) . '" alt="Logo" class="w-16 h-16 mx-auto mb-4 rounded-full shadow-lg">';
                } else {
                    echo '<i class="fas fa-futbol text-4xl text-center mb-4 text-blue-500"></i>';
                }
            ?>';
            content.innerHTML = `
                <div class="text-center bg-gradient-to-r from-blue-50 to-indigo-50 p-6 rounded-lg mb-6 border border-blue-200">
                    ${logoHtml}
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">${storeName}</h1>
                    <p class="text-sm text-gray-600 mb-1">ការបញ្ជាក់ការបង់ប្រាក់</p>
                    <p class="text-sm text-gray-600 mb-1">អ្នកលក់: <span class="font-medium">${cashierName}</span></p>
                    <p class="text-sm text-gray-600">កាលបរិច្ឆេទ: <span class="font-medium">${dateStr}</span></p>
                </div>
                <div class="mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <label class="block text-lg font-semibold text-gray-800 mb-3">តារាងដែលបានចុចបញ្ជប់</label>
                            <button id="toggle-available" class="mb-3 px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Undisable</button>
                            <div class="space-y-3 max-h-40 overflow-y-auto">
                                <?php 
                                $unselectedTables = array_filter($tables, function($table) {
                                    return $table['status'] === 'available';
                                });
                                foreach ($unselectedTables as $table): 
                                ?>
                                    <label class="flex items-center p-3 bg-white border border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-300 cursor-pointer transition-colors">
                                        <input type="checkbox" name="table-checkbox" value="<?php echo $table['id']; ?>" class="mr-3 text-blue-600 focus:ring-blue-500" disabled>
                                        <span class="text-gray-700 font-medium"><?php echo htmlspecialchars($table['name'] . ' (' . ($table['table_number'] ?: $table['id']) . ')'); ?><span class="selected-text"></span></span>
                                    </label>
                                <?php endforeach; ?>
                                <?php if (empty($unselectedTables)): ?>
                                    <p class="text-gray-500 text-sm">មិនមានតារាងទំនេរទេ។</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <label class="block text-lg font-semibold text-gray-800 mb-3">ជ្រើសរើសបង្កាន់ដៃ:</label>
                            <div class="space-y-3">
                                <label class="flex items-center p-3 bg-white border border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-300 cursor-pointer transition-colors">
                                    <input type="checkbox" name="receipt-checkbox" value="1" class="mr-3 text-blue-600 focus:ring-blue-500"> 
                                    <span class="text-gray-700 font-medium">បង្កាន់ដៃ 1</span>
                                </label>
                                <label class="flex items-center p-3 bg-white border border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-300 cursor-pointer transition-colors">
                                    <input type="checkbox" name="receipt-checkbox" value="2" class="mr-3 text-blue-600 focus:ring-blue-500"> 
                                    <span class="text-gray-700 font-medium">បង្កាន់ដៃ 2</span>
                                </label>
                                <label class="flex items-center p-3 bg-white border border-gray-300 rounded-lg hover:bg-blue-50 hover:border-blue-300 cursor-pointer transition-colors">
                                    <input type="checkbox" name="receipt-checkbox" value="3" class="mr-3 text-blue-600 focus:ring-blue-500"> 
                                    <span class="text-gray-700 font-medium">បង្កាន់ដៃ 3</span>
                                </label>
                            </div>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                            <label class="block text-lg font-semibold text-gray-800 mb-3">តារាងដែលបានជ្រើសរើស (បានកក់/កំពុងដំណើរការ):</label>
                            <div class="space-y-3 max-h-40 overflow-y-auto">
                                <?php 
                                $selectedTables = array_filter($tables, function($table) {
                                    return in_array($table['status'], ['booked', 'running']);
                                });
                                foreach ($selectedTables as $table): 
                                ?>
                                    <label class="flex items-center p-3 bg-green-50 border border-green-300 rounded-lg hover:bg-green-100 hover:border-green-400 cursor-pointer transition-colors">
                                        <input type="checkbox" name="table-checkbox" value="<?php echo $table['id']; ?>" class="mr-3 text-green-600 focus:ring-green-500">
                                        <span class="text-gray-700 font-medium"><?php echo htmlspecialchars($table['name'] . ' (' . ($table['table_number'] ?: $table['id']) . ') - ' . ucfirst($table['status'])); ?><span class="selected-text"></span></span>
                                    </label>
                                <?php endforeach; ?>
                                <?php if (empty($selectedTables)): ?>
                                    <p class="text-gray-500 text-sm">មិនមានតារាងដែលបានជ្រើសរើសទេ។</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
                        <h3 class="text-lg font-bold text-gray-800 mb-4">ទំនិញដែលបានទិញ:</h3>
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="text-left py-2 px-3 font-semibold text-gray-700">ទំនិញ</th>
                                    <th class="text-right py-2 px-3 font-semibold text-gray-700">តម្លៃ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
            `;
            cart.forEach(function(item){
                content.innerHTML += `
                                <tr class="hover:bg-gray-50">
                                    <td class="py-2 px-3 text-gray-800">${item.name} x ${item.qty}${item.discount > 0 ? ' (' + item.discount + '% off)' : ''}</td>
                                    <td class="py-2 px-3 text-right font-medium text-gray-900">៛ ${Math.round(((item.price * (1 - (item.discount || 0)/100) * item.qty) * window.EXCHANGE_RATE) / 100) * 100}</td>
                                </tr>
                `;
            });
            content.innerHTML += `
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-6 bg-gradient-to-r from-green-50 to-emerald-50 p-4 rounded-lg border border-green-200">
                        <div class="flex justify-between items-center">
                            <span class="text-xl font-bold text-gray-800">សរុប:</span>
                            <span class="text-2xl font-bold text-green-600">៛ ${document.getElementById('pos-total-amount-riel').textContent}</span>
                        </div>
                    </div>
                </div>
            `;
            modal.classList.remove('hidden');
            // Make receipt checkboxes behave as radio buttons
            document.querySelectorAll('input[name="receipt-checkbox"]').forEach(cb => {
                cb.addEventListener('change', function(){
                    if (this.checked) {
                        document.querySelectorAll('input[name="receipt-checkbox"]').forEach(other => {
                            if (other !== this) other.checked = false;
                        });
                    }
                });
            });
            // Update selected text for table checkboxes
            document.querySelectorAll('input[name="table-checkbox"]').forEach(cb => {
                cb.addEventListener('change', function(){
                    var span = this.closest('label').querySelector('.selected-text');
                    if (this.checked) {
                        span.textContent = ' - បានជ្រើសរើស';
                    } else {
                        span.textContent = '';
                    }
                });
            });
            // Toggle available tables
            var toggleBtn = document.getElementById('toggle-available');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(){
                    var checkboxes = document.querySelectorAll('input[name="table-checkbox"][disabled]');
                    checkboxes.forEach(cb => {
                        cb.disabled = !cb.disabled;
                    });
                    this.textContent = this.textContent === 'Undisable' ? 'Disable' : 'Undisable';
                });
            }
        }

        var paymentConfirmBtn = document.getElementById('payment-confirm-btn');
        if (paymentConfirmBtn) paymentConfirmBtn.addEventListener('click', function(){
            var tableCheckboxes = document.querySelectorAll('input[name="table-checkbox"]:checked');
            var receiptCheckboxes = document.querySelectorAll('input[name="receipt-checkbox"]:checked');
            var tableId = tableCheckboxes.length > 0 ? tableCheckboxes[0].value : null;
            var receiptNumber = receiptCheckboxes.length > 0 ? receiptCheckboxes[0].value : null;
            if (!tableId || !receiptNumber) {
                showToast('សូមជ្រើសរើសតារាង និងលេខបង្កាន់ដៃ', 'warning');
                return;
            }
            // Checkout
            fetch('?action=checkout', {
                method: 'POST',
                headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
                body: JSON.stringify({
                    items: cart.map(function(i){ return {id: i.id, qty: i.qty, price: i.price * (1 - (i.discount || 0)/100), discount: i.discount || 0}; }),
                    table_id: tableId,
                    receipt_number: receiptNumber
                })
            }).then(function(r){ return r.json(); }).then(function(data){
                if (data && data.success) {
                    showToast(paymentSuccessfulText, 'success');
                    cart = []; renderCart();
                    document.getElementById('payment-modal').classList.add('hidden');
                    setTimeout(function(){ window.location.reload(); }, 1000);
                } else {
                    showToast(paymentFailedText, 'error');
                }
            }).catch(function(){ showToast(requestFailedText, 'error'); });
        });

        var paymentCancelBtn = document.getElementById('payment-cancel-btn');
        if (paymentCancelBtn) paymentCancelBtn.addEventListener('click', function(){
            document.getElementById('payment-modal').classList.add('hidden');
        });

        var qrConfirmBtn = document.getElementById('qr-confirm-btn');
        if (qrConfirmBtn) qrConfirmBtn.addEventListener('click', function(){
            localStorage.setItem('confirm_payment', 'true');
            document.getElementById('qr-modal').classList.add('hidden');
        });

        var qrCancelBtn = document.getElementById('qr-cancel-btn');
        if (qrCancelBtn) qrCancelBtn.addEventListener('click', function(){
            document.getElementById('qr-modal').classList.add('hidden');
        });

        // Return functionality
        document.addEventListener('click', function(e){
            var btn = e.target.closest('.return-btn');
            if (btn) {
                var id = btn.getAttribute('data-id');
                var productId = btn.getAttribute('data-product-id');
                var qty = btn.getAttribute('data-qty');
                if (confirm(confirmReturnText)) {
                    fetch('?action=return_transaction', {
                        method: 'POST',
                        headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
                        body: JSON.stringify({id: id, product_id: productId, quantity: qty})
                    }).then(function(r){ return r.json(); }).then(function(data){
                        if (data && data.success) {
                            showToast(itemReturnedText, 'success');
                            setTimeout(function(){ window.location.reload(); }, 1000);
                        } else {
                            showToast(data.message || returnFailedText, 'error');
                        }
                    }).catch(function(){ showToast(requestFailedText, 'error'); });
                }
            }
        });

        // No select element; price field is set when clicking a product card.

        // Size select
        var sizeSelect = document.getElementById('size-select');
        var currentSize = localStorage.getItem('posCardSize') || 'medium';
        if (sizeSelect) {
            sizeSelect.value = currentSize;
            applySize(currentSize);

            sizeSelect.addEventListener('change', function() {
                var size = this.value;
                localStorage.setItem('posCardSize', size);
                applySize(size);
            });
        }

        function applySize(size) {
            var grid = document.getElementById('products-grid');
            grid.classList.remove('grid-cols-2', 'md:grid-cols-3', 'lg:grid-cols-4', 'grid-cols-3', 'md:grid-cols-4', 'lg:grid-cols-5', 'grid-cols-4', 'md:grid-cols-5', 'lg:grid-cols-6', 'gap-2', 'gap-4', 'gap-6');
            if (size === 'small') {
                grid.classList.add('grid-cols-4', 'md:grid-cols-5', 'lg:grid-cols-6', 'gap-2');
            } else if (size === 'medium') {
                grid.classList.add('grid-cols-3', 'md:grid-cols-4', 'lg:grid-cols-5', 'gap-4');
            } else if (size === 'large') {
                grid.classList.add('grid-cols-2', 'md:grid-cols-3', 'lg:grid-cols-4', 'gap-6');
            }
        }

        // Category filter buttons
        var currentCategory = 'all';
        var currentSearch = '';

        function applyFilters() {
            var visibleCount = 0;
            document.querySelectorAll('.product-card').forEach(card => {
                var categoryMatch = currentCategory === 'all' || card.dataset.category == currentCategory;
                var searchMatch = currentSearch === '' || card.dataset.name.toLowerCase().includes(currentSearch.toLowerCase());
                if (categoryMatch && searchMatch) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            // Show/hide no results message
            var noResults = document.getElementById('no-results-message');
            if (visibleCount === 0) {
                if (!noResults) {
                    noResults = document.createElement('div');
                    noResults.id = 'no-results-message';
                    noResults.className = 'text-center text-gray-500 italic mt-4';
                    noResults.textContent = noProductsFoundText;
                    document.getElementById('products-grid').appendChild(noResults);
                }
                noResults.style.display = 'block';
            } else {
                if (noResults) {
                    noResults.style.display = 'none';
                }
            }
        }

        document.querySelectorAll('.category-filter').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.category-filter').forEach(b => {
                    b.classList.remove('bg-blue-500', 'text-white');
                    b.classList.add('bg-gray-300', 'text-gray-700');
                });
                this.classList.remove('bg-gray-300', 'text-gray-700');
                this.classList.add('bg-blue-500', 'text-white');
                currentCategory = this.dataset.category;
                applyFilters();
            });
        });

        // Search input (live search)
        var productSearch = document.getElementById('product-search');
        if (productSearch) productSearch.addEventListener('input', function() {
            currentSearch = this.value.trim();
            applyFilters();
        });

        // Search button (additional trigger)
        var searchBtn = document.getElementById('search-btn');
        if (searchBtn) searchBtn.addEventListener('click', function() {
            currentSearch = document.getElementById('product-search').value.trim();
            applyFilters();
        });

        // Clear search button
        var clearSearch = document.getElementById('clear-search');
        if (clearSearch) clearSearch.addEventListener('click', function() {
            document.getElementById('product-search').value = '';
            currentSearch = '';
            applyFilters();
        });

        renderCart();
        applyFilters();
        if (isDisplay) {
            cart = JSON.parse(localStorage.getItem('pos-cart') || '[]');
            renderCart();
            applyFilters();
            window.addEventListener('storage', function(e) {
                if (e.key === 'pos-cart') {
                    cart = JSON.parse(e.newValue || '[]');
                    renderCart();
                }
                if (e.key === 'show_qr' && e.newValue === 'true') {
                    document.getElementById('qr-modal').classList.remove('hidden');
                    localStorage.removeItem('show_qr');
                }
            });
        } else {
            window.addEventListener('storage', function(e) {
                if (e.key === 'confirm_payment' && e.newValue === 'true') {
                    fetch('?action=checkout', {
                        method: 'POST',
                        headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
                        body: JSON.stringify({items: cart.map(function(i){ return {id: i.id, qty: i.qty, price: i.price * (1 - (i.discount || 0)/100), discount: i.discount || 0}; })})
                    }).then(function(r){ return r.json(); }).then(function(data){
                        if (data && data.success) {
                            window.print();
                            showToast('Payment successful', 'success');
                            cart = []; renderCart();
                            localStorage.removeItem('confirm_payment');
                        } else {
                            showToast(paymentFailedText, 'error');
                        }
                    }).catch(function(){ showToast(requestFailedText, 'error'); });
                }
            });
        }
    })();



    // Shift Timer
    if (shiftOpened && <?php echo $openedAtTimestamp ? 'true' : 'false'; ?>) {
        var openedAt = <?php echo $openedAtTimestamp; ?>; // s
        var storedElapsed = localStorage.getItem('pos_elapsed');
        if (storedElapsed) {
            openedAt = Math.floor(Date.now() / 1000) - parseInt(storedElapsed);
        }
        setInterval(function() {
            var now = Math.floor(Date.now() / 1000);
            var elapsed = now - openedAt;
            var hours = Math.floor(elapsed / 3600);
            var minutes = Math.floor((elapsed % 3600) / 60);
            var seconds = Math.floor(elapsed % 60);
            var timerEl = document.getElementById('shift-timer');
            if (timerEl) {
                timerEl.textContent = 
                    (hours < 10 ? '0' : '') + hours + ':' +
                    (minutes < 10 ? '0' : '') + minutes + ':' +
                    (seconds < 10 ? '0' : '') + seconds;
            }
            localStorage.setItem('pos_elapsed', elapsed);
        }, 1000);
    }


    var shiftForm = document.getElementById('shift-form');
    if (shiftForm) shiftForm.addEventListener('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        fetch('?action=open_shift', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: formData
        }).then(function(r) { return r.json(); }).then(function(data) {
            if (data.success) {
                localStorage.setItem('pos_elapsed', 0);
                showToast(shiftOpenedText, 'success');
                window.location.href = '?action=pos';
            } else {
                showToast(failedOpenShiftText + (data.message || 'Unknown error'), 'error');
            }
        }).catch(function() {
            showToast(requestFailedText, 'error');
        });
    });

    function closeShift() {
        fetch('?action=get_shift_summary', {
            method: 'GET'
        }).then(function(r) { return r.json(); }).then(function(data) {
            if (data.success) {
                var content = document.getElementById('shift-summary-content');
                var startingCashDisplay = Math.floor((data.starting_currency === 'usd' ? (data.starting_cash * window.EXCHANGE_RATE) : data.starting_cash) / 100) * 100;
                var totalSalesDisplay = data.transactions.reduce(function(sum, t) {
                    return sum + Math.floor((t.price * t.quantity * window.EXCHANGE_RATE) / 100) * 100;
                }, 0);
                var totalSpentDisplay = Math.floor((data.total_spent * window.EXCHANGE_RATE) / 100) * 100;
                var netCashDisplay = Math.floor((startingCashDisplay + totalSalesDisplay - totalSpentDisplay) / 100) * 100;
                content.innerHTML = `
                    <p><strong>${startingCashText}</strong> ៛ ${startingCashDisplay}</p>
                    <p><strong>${totalSalesText}</strong> ៛ ${totalSalesDisplay}</p>
                    <p><strong>${totalSpentText}</strong> ៛ ${totalSpentDisplay}</p>
                    <p><strong>${netCashText}</strong> ៛ ${netCashDisplay}</p>
                    <p><strong>Duration:</strong> ${data.duration}</p>
                    <h3 class="mt-4 mb-2 font-bold">${transactionsText} (${data.transactions.length}):</h3>
                    <ul class="max-h-40 overflow-y-auto text-sm">
                        ${data.transactions.map(function(t) { return `<li>${t.date} - ${t.product_name || 'Unknown'} (${t.product_id}) x ${t.quantity} - ៛ ${Math.floor((t.price * t.quantity * window.EXCHANGE_RATE) / 100) * 100}</li>`; }).join('')}
                    </ul>
                `;
                // Replace duration with current timer display
                var timerEl = document.getElementById('shift-timer');
                if (timerEl) {
                    content.innerHTML = content.innerHTML.replace(data.duration, timerEl.textContent);
                }
                document.getElementById('close-shift-modal').classList.remove('hidden');
            } else {
                showToast(data.message || failedGetSummaryText, 'error');
            }
        }).catch(function() {
            showToast('Request failed', 'error');
        });
    }

    var closeShiftConfirm = document.getElementById('close-shift-confirm');
    if (closeShiftConfirm) closeShiftConfirm.addEventListener('click', function() {
        // Reset the timer display
        var timerEl = document.getElementById('shift-timer');
        if (timerEl) timerEl.textContent = '00:00:00';
        localStorage.removeItem('pos_elapsed');
        fetch('?action=close_shift', {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function(r) { return r.json(); }).then(function(data) {
            if (data.success) {
                showToast(shiftClosedText, 'success');
                setTimeout(function() { window.location.reload(); }, 1000);
            } else {
                showToast(failedCloseShiftText + (data.message || 'Unknown error'), 'error');
            }
            document.getElementById('close-shift-modal').classList.add('hidden');
        }).catch(function() {
            showToast(requestFailedText, 'error');
        });
    });

    var closeShiftCancel = document.getElementById('close-shift-cancel');
    if (closeShiftCancel) closeShiftCancel.addEventListener('click', function() {
        document.getElementById('close-shift-modal').classList.add('hidden');
    });

    function showToast(message, type) {
        var container = document.getElementById('toast-container');
        var toast = document.createElement('div');
        toast.className = 'p-4 rounded-lg shadow-lg text-white font-medium transition-all duration-300 transform translate-x-full';
        if (type === 'success') {
            toast.classList.add('bg-green-500');
        } else if (type === 'error') {
            toast.classList.add('bg-red-500');
        } else if (type === 'warning') {
            toast.classList.add('bg-yellow-500');
        } else {
            toast.classList.add('bg-blue-500');
        }
        toast.textContent = message;
        container.appendChild(toast);
        // Animate in
        setTimeout(function() {
            toast.classList.remove('translate-x-full');
        }, 10);
        // Auto remove after 3 seconds
        setTimeout(function() {
            toast.classList.add('translate-x-full');
            setTimeout(function() {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, 3000);
    }

    function toggleTransactions() {
        var list = document.getElementById('transactions-list');
        var icon = document.getElementById('transactions-icon');
        if (list.classList.contains('hidden')) {
            list.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            list.classList.add('hidden');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    }

    // Calculator functions
    var calcExpression = '';
    function openCalculator() {
        document.getElementById('calculator-modal').classList.remove('hidden');
        calcExpression = '';
        updateCalcDisplay();
    }

    function updateCalcDisplay() {
        var display = document.getElementById('calc-display');
        display.value = calcExpression.replace(/\//g, '÷').replace(/\*/g, '×');
    }

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('calc-btn')) {
            var buttonText = e.target.textContent.trim();
            // Translate symbols to operators
            var value = buttonText;
            if (value === '÷') value = '/';
            else if (value === '×') value = '*';
            calcExpression += value;
            updateCalcDisplay();
        }
    });

    var calcEquals = document.getElementById('calc-equals');
    if (calcEquals) calcEquals.addEventListener('click', function() {
        var display = document.getElementById('calc-display');
        try {
            var result = eval(calcExpression);
            calcExpression = result.toString();
            updateCalcDisplay();
        } catch {
            calcExpression = errorText;
            updateCalcDisplay();
        }
    });

    var calcClear = document.getElementById('calc-clear');
    if (calcClear) calcClear.addEventListener('click', function() {
        calcExpression = '';
        updateCalcDisplay();
    });

    var calcClose = document.getElementById('calc-close');
    if (calcClose) calcClose.addEventListener('click', function() {
        document.getElementById('calculator-modal').classList.add('hidden');
    });

    // Dropdown toggle
    var dropdownBtn = document.getElementById('dropdown-btn');
    var dropdownMenu = document.getElementById('dropdown-menu');
    if (dropdownBtn && dropdownMenu) {
        dropdownBtn.addEventListener('click', function(e) {
            e.preventDefault();
            dropdownMenu.classList.toggle('hidden');
        });
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!dropdownBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.add('hidden');
            }
        });
    }

    function openQRUpload() {
        document.getElementById('qr-upload-modal').classList.remove('hidden');
        dropdownMenu.classList.add('hidden');
    }

    // QR Upload form
    var qrUploadForm = document.getElementById('qr-upload-form');
    if (qrUploadForm) qrUploadForm.addEventListener('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        fetch('?action=upload_qr', {
            method: 'POST',
            body: formData
        }).then(r => r.json()).then(data => {
            if (data.success) {
                showToast('QR codes uploaded successfully', 'success');
                document.getElementById('qr-upload-modal').classList.add('hidden');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast('Upload failed: ' + (data.message || 'Unknown error'), 'error');
            }
        }).catch(() => showToast('Request failed', 'error'));
    });

    var qrUploadCancel = document.getElementById('qr-upload-cancel');
    if (qrUploadCancel) qrUploadCancel.addEventListener('click', function() {
        document.getElementById('qr-upload-modal').classList.add('hidden');
    });


</script>

<script>
    // Poster Slider
    var posterSlides = document.getElementById('poster-slides');
    var posterDots = document.querySelectorAll('.poster-dot');
    var currentPosterSlide = 0;
    var posterSlideCount = posterDots.length;

    function showPosterSlide(index) {
        if (posterSlideCount === 0) return;
        currentPosterSlide = index;
        if (posterSlides) {
            posterSlides.style.transform = 'translateX(-' + (index * 100) + '%)';
        }
        posterDots.forEach((dot, i) => {
            dot.classList.toggle('bg-white', i === index);
            dot.classList.toggle('bg-gray-500', i !== index);
        });
    }

    if (posterSlideCount > 0) {
        // Auto slide every 5 seconds
        setInterval(function() {
            currentPosterSlide = (currentPosterSlide + 1) % posterSlideCount;
            showPosterSlide(currentPosterSlide);
        }, 5000);

        // Dot navigation
        posterDots.forEach((dot, index) => {
            dot.addEventListener('click', function() {
                showPosterSlide(index);
            });
        });

        // Initial show
        showPosterSlide(0);
    }
</script>

<?php include __DIR__ . '/../footer.php'; ?>