<?php include __DIR__ . '/header.php'; ?>

<?php
$showStock = isset($_GET['start_date']) || isset($_GET['end_date']) || isset($_GET['category']);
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

<!-- Nav Tabs -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <nav class="flex space-x-4" id="report-tabs">
        <button class="tab-btn px-4 py-2 <?php echo !$showStock && !isset($_GET['low_stock']) ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="overview"><i class="fas fa-tachometer-alt mr-2"></i><?php echo __('Overview'); ?></button>
        <button class="tab-btn px-4 py-2 <?php echo $showStock ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="stock"><i class="fas fa-boxes mr-2"></i><?php echo __('Stock Report'); ?></button>
        <button class="tab-btn px-4 py-2 <?php echo isset($_GET['low_stock']) ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="low_stock"><i class="fas fa-exclamation-triangle mr-2"></i>ពិនិត្យស្តុកជិតអស់</button>
        <button class="tab-btn px-4 py-2 <?php echo isset($_GET['stock_io']) ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="stock_io"><i class="fas fa-exchange-alt mr-2"></i>ស្តុកចូល/ចេញ</button>
    </nav>
</div>

<!-- Overview Tab -->
<div id="overview-tab" class="tab-content <?php echo $showStock ? 'hidden' : ''; ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow">
            <h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Total Stock Value'); ?></h3>
            <p class="text-3xl font-bold text-green-600">៛<?php echo number_format( round($totalStockValue * $exchangeRate / 100) * 100 , 0); ?></p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow">
            <h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Total Items in Stock'); ?></h3>
            <p class="text-3xl font-bold text-blue-600"><?php echo $totalItems; ?></p>
        </div>
    </div>
</div>

<!-- Stock In/Out Tab -->
<div id="stock_io-tab" class="tab-content hidden">
    <div class="bg-gradient-to-br from-blue-50 to-indigo-100 p-8 rounded-2xl shadow-xl mb-8 border border-blue-200">
        <h2 class="text-3xl font-bold mb-6 text-gray-800 flex items-center">
            <i class="fas fa-exchange-alt text-blue-600 mr-4 text-4xl"></i>
            ស្តុកចូល/ចេញ (Stock In/Out)
        </h2>
        <p class="text-sm text-gray-600 mb-8 bg-white p-4 rounded-lg shadow-sm border-l-4 border-blue-500">
            <i class="fas fa-info-circle text-blue-500 mr-2"></i>
            <?php echo __('Showing stock-out (sales) transactions from POS. Stock-in history is logged when adding stock to products.'); ?>
        </p>

        <!-- Filter Form -->
        <form method="GET" action="?action=report" class="mb-8 bg-white p-6 rounded-xl shadow-md border border-gray-200">
            <input type="hidden" name="action" value="report">
            <input type="hidden" name="stock_io" value="1">
            <h3 class="text-lg font-semibold mb-4 text-gray-800">Filter ស្តុកចូល/ចេញ</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ថ្ងៃចាប់ផ្តើម</label>
                    <input type="date" name="stock_io_start_date" value="<?php echo htmlspecialchars($_GET['stock_io_start_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ថ្ងៃបញ្ចប់</label>
                    <input type="date" name="stock_io_end_date" value="<?php echo htmlspecialchars($_GET['stock_io_end_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg font-semibold transition-colors shadow-md hover:shadow-lg">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </div>
        </form>

        <!-- Export Buttons -->
        <div class="flex gap-4 mb-8">
            <a href="?action=export_stock_io_excel&stock_io_start_date=<?= htmlspecialchars($_GET['stock_io_start_date'] ?? '') ?>&stock_io_end_date=<?= htmlspecialchars($_GET['stock_io_end_date'] ?? '') ?>" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                <i class="fas fa-file-excel mr-2"></i>Export to Excel
            </a>
            <button onclick="exportToPDF()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                <i class="fas fa-file-pdf mr-2"></i>Export to PDF
            </button>
        </div>

        <!-- Stock Out Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h3 class="text-xl font-semibold mb-4 text-red-700 flex items-center">
                <i class="fas fa-minus-circle text-red-500 mr-3"></i>
                <?php echo __('Stock Out (Sales)'); ?>
            </h3>
            <?php if (empty($transactions)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-shopping-cart text-gray-300 text-6xl mb-4"></i>
                    <p class="text-gray-500 text-lg"><?php echo __('No POS sales transactions found for the selected period.'); ?></p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gradient-to-r from-red-50 to-red-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-hashtag mr-2"></i><?php echo __('ID'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-calendar-alt mr-2"></i><?php echo __('Date'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-box mr-2"></i><?php echo __('Product'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-sort-numeric-down mr-2"></i><?php echo __('Qty'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-dollar-sign mr-2"></i><?php echo __('Price'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-calculator mr-2"></i><?php echo __('Total'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-red-700 uppercase tracking-wider">
                                    <i class="fas fa-user mr-2"></i><?php echo __('Seller'); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php foreach ($transactions as $t): ?>
                                <tr class="hover:bg-red-50 transition-colors duration-200">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?php echo $t['id']; ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo date('d/m/Y h:i:s A', strtotime($t['date'])); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <?php
                                            $src = '';
                                            if (!empty($t['image_data'])) {
                                                $src = 'data:' . $t['mime_type'] . ';base64,' . base64_encode($t['image_data']);
                                            } elseif (!empty($t['image'])) {
                                                $src = htmlspecialchars($t['image']);
                                            }
                                            if ($src): ?>
                                                <img class="h-10 w-10 rounded-lg object-cover shadow-sm mr-3" src="<?php echo $src; ?>" alt="Product">
                                            <?php else: ?>
                                                <div class="h-10 w-10 rounded-lg bg-gray-200 flex items-center justify-center mr-3">
                                                    <i class="fas fa-image text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="font-medium"><?php echo htmlspecialchars($t['product_name'] ?? 'Unknown'); ?></span>
                                                <span class="text-gray-500 ml-2">(ID: <?php echo $t['product_id']; ?>)</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-red-600 font-semibold"><?php echo intval($t['quantity']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900">$<?php echo number_format(floatval($t['price']), 2); ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold text-red-700">$<?php echo number_format(floatval($t['price']) * intval($t['quantity']), 2); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars($t['seller_name'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Stock In Section -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-xl font-semibold mb-4 text-green-700 flex items-center">
                <i class="fas fa-plus-circle text-green-500 mr-3"></i>
                <?php echo __('Stock In (Notes)'); ?>
            </h3>
            <?php if (!empty($stockIns)): ?>
                <div class="overflow-x-auto rounded-lg border border-gray-200 shadow-sm">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gradient-to-r from-green-50 to-green-100">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-green-700 uppercase tracking-wider">
                                    <i class="fas fa-calendar-alt mr-2"></i><?php echo __('Date'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-green-700 uppercase tracking-wider">
                                    <i class="fas fa-box mr-2"></i><?php echo __('Product'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-green-700 uppercase tracking-wider">
                                    <i class="fas fa-sort-numeric-up mr-2"></i><?php echo __('Qty'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-green-700 uppercase tracking-wider">
                                    <i class="fas fa-user mr-2"></i><?php echo __('Source'); ?>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-green-700 uppercase tracking-wider">
                                    <i class="fas fa-sticky-note mr-2"></i><?php echo __('Note'); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <?php foreach ($stockIns as $si): ?>
                                <tr class="hover:bg-green-50 transition-colors duration-200">
                                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo date('d/m/Y h:i:s A', strtotime($si['created_at'])); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <?php
                                            $src = '';
                                            if (!empty($si['image_data'])) {
                                                $src = 'data:' . $si['mime_type'] . ';base64,' . base64_encode($si['image_data']);
                                            } elseif (!empty($si['image'])) {
                                                $src = htmlspecialchars($si['image']);
                                            }
                                            if ($src): ?>
                                                <img class="h-10 w-10 rounded-lg object-cover shadow-sm mr-3" src="<?php echo $src; ?>" alt="Product">
                                            <?php else: ?>
                                                <div class="h-10 w-10 rounded-lg bg-gray-200 flex items-center justify-center mr-3">
                                                    <i class="fas fa-image text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="font-medium"><?php echo htmlspecialchars($si['product_name'] ?? 'Unknown'); ?></span>
                                                <span class="text-gray-500 ml-2">(ID: <?php echo $si['product_id']; ?>)</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-green-600 font-semibold"><?php echo intval($si['qty']); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars($si['source_user'] ?? ''); ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars($si['note'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-gradient-to-r from-yellow-50 to-yellow-100 border border-yellow-200 p-6 rounded-xl">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-triangle text-yellow-500 text-3xl mr-4"></i>
                        <div>
                            <p class="text-sm text-gray-700 font-medium"><?php echo __('No stock-in entries found for the selected period.'); ?></p>
                            <p class="text-sm text-gray-600 mt-1"><?php echo __('Increase product stock via the inventory edit/create screen to log stock-in.'); ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Low Stock Tab -->
<div id="low_stock-tab" class="tab-content <?php echo isset($_GET['low_stock']) ? '' : 'hidden'; ?>">
    <div class="bg-white p-6 rounded-xl shadow-lg">
        <h2 class="text-2xl font-bold mb-6 text-gray-800 flex items-center">
            <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
            <?php echo __('Low Stock Alert (Stock < 10)'); ?>
        </h2>
        <?php if (empty($lowStockProducts)): ?>
            <div class="text-center py-8">
                <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
                <p class="text-green-600 text-lg"><?php echo __('All products have sufficient stock.'); ?></p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($lowStockProducts as $product): ?>
                    <?php
                    $src = '';
                    if (!empty($product['image_data'])) {
                        $src = 'data:' . $product['mime_type'] . ';base64,' . base64_encode($product['image_data']);
                    } elseif (!empty($product['image'])) {
                        $src = htmlspecialchars($product['image']);
                    }
                    ?>
                    <div class="bg-gradient-to-r from-red-50 to-red-100 border border-red-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='?action=inventory&low_stock=1'">
                        <div class="flex items-center mb-3">
                            <?php if ($src): ?>
                                <img src="<?php echo $src; ?>" alt="Product Image" class="w-12 h-12 object-cover rounded-lg shadow-md mr-3">
                            <?php else: ?>
                                <div class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-image text-gray-400"></i>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($product['name']); ?></h3>
                            </div>
                            <i class="fas fa-arrow-right text-red-500"></i>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600"><?php echo __('Stock: '); ?><span class="font-bold text-red-600"><?php echo $product['stock']; ?></span></span>
                            <span class="bg-red-500 text-white px-2 py-1 rounded-full text-xs font-bold"><?php echo __('Low'); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Stock Tab -->
<div id="stock-tab" class="tab-content <?php echo $showStock ? '' : 'hidden'; ?>">
    <!-- Filter -->
    <div class="bg-white p-6 rounded-xl shadow-lg mb-6">
        <h2 class="text-xl font-bold mb-4 text-gray-800"><?php echo __('Filter Stock Reports'); ?></h2>
        <form method="GET" action="?action=report" class="flex gap-4 items-end">
            <input type="hidden" name="action" value="report">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><?php echo __('Start Date'); ?></label>
                <input type="date" name="start_date" value="<?php echo htmlspecialchars($_GET['start_date'] ?? ''); ?>" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><?php echo __('End Date'); ?></label>
                <input type="date" name="end_date" value="<?php echo htmlspecialchars($_GET['end_date'] ?? ''); ?>" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><?php echo __('Category'); ?></label>
                <select name="category" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    <option value=""><?php echo __('All Categories'); ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Filter'); ?></button>
        </form>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-lg">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                <i class="fas fa-chart-line text-blue-500 mr-3"></i>
                <?php echo __('Stock Report'); ?>
            </h2>
            <div class="text-sm text-gray-500">
                <?php echo __('Total Products'); ?>: <span class="font-semibold text-gray-700"><?php echo count($products); ?></span>
            </div>
        </div>
        <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-blue-50 to-indigo-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-box mr-2"></i><?php echo __('Product'); ?>
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-calendar-alt mr-2"></i>ថ្ងៃបង្កើត
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-cubes mr-2"></i><?php echo __('Stock'); ?>
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-dollar-sign mr-2"></i><?php echo __('Price'); ?>
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-calculator mr-2"></i><?php echo __('Value'); ?>
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-shopping-cart mr-2"></i><?php echo __('Sold Qty'); ?>
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                <i class="fas fa-chart-bar mr-2"></i><?php echo __('Sales'); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        <?php foreach ($products as $index => $product): ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-200 <?php echo $index % 2 === 0 ? 'bg-white' : 'bg-gray-25'; ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <?php
                                            $src = '';
                                            if (!empty($product['image_data'])) {
                                                $src = 'data:' . $product['mime_type'] . ';base64,' . base64_encode($product['image_data']);
                                            } elseif (!empty($product['image'])) {
                                                $src = htmlspecialchars($product['image']);
                                            }
                                            if ($src): ?>
                                                <img class="h-10 w-10 rounded-lg object-cover shadow-sm" src="<?php echo $src; ?>" alt="Product">
                                            <?php else: ?>
                                                <div class="h-10 w-10 rounded-lg bg-gray-200 flex items-center justify-center">
                                                    <i class="fas fa-image text-gray-400"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php 
                                    $createdAt = $product['created_at'] ?? null;
                                    if ($createdAt && $createdAt !== '0000-00-00 00:00:00') {
                                        echo date('d/m/Y h:i:s A', strtotime($createdAt));
                                    } else {
                                        echo '<span class="text-gray-400 italic">មិនមានទិន្នន័យ</span>';
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                        <?php echo intval($product['stock']) < 10 ? 'bg-red-100 text-red-800' : 
                                                   (intval($product['stock']) < 50 ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); ?>">
                                        <?php echo intval($product['stock']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    ៛ <?php echo number_format(round(($product['price'] ?? 0) * $exchangeRate / 100) * 100, 0); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    ៛ <?php echo number_format(round(($product['stock'] * $product['price']) * $exchangeRate / 100) * 100, 0); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo intval($product['sold_qty'] ?? 0); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-green-600">
                                    ៛ <?php echo number_format(round((($product['sales_total'] ?? 0) * $exchangeRate) / 100) * 100, 0); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-gradient-to-r from-gray-50 to-gray-100">
                        <tr class="font-semibold text-gray-900">
                            <td colspan="4" class="px-6 py-4 text-right text-sm font-bold">
                                <i class="fas fa-calculator mr-2 text-blue-500"></i><?php echo __('Total'); ?>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold text-blue-600">
                                ៛ <?php echo number_format(round($totalStockValue * $exchangeRate / 100) * 100, 0); ?>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold text-purple-600">
                                <?php echo intval($totalSoldQty ?? 0); ?>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold text-green-600">
                                ៛ <?php echo number_format(round(($totalSalesValue ?? 0) * $exchangeRate / 100) * 100, 0); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- Summary Cards -->
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gradient-to-r from-blue-50 to-blue-100 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-boxes text-blue-500 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-blue-600"><?php echo __('Total Stock Value'); ?></p>
                            <p class="text-lg font-bold text-blue-900">៛ <?php echo number_format(round($totalStockValue * $exchangeRate / 100) * 100, 0); ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-green-50 to-green-100 p-4 rounded-lg border border-green-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-chart-line text-green-500 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-green-600"><?php echo __('Total Sales Value'); ?></p>
                            <p class="text-lg font-bold text-green-900">៛ <?php echo number_format(round(($totalSalesValue ?? 0) * $exchangeRate / 100) * 100, 0); ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-purple-50 to-purple-100 p-4 rounded-lg border border-purple-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-shopping-cart text-purple-500 text-2xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-purple-600"><?php echo __('Items Sold'); ?></p>
                            <p class="text-lg font-bold text-purple-900"><?php echo intval($totalSoldQty ?? 0); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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

    // Activate stock_io tab if parameter is set
    if ('<?php echo isset($_GET['stock_io']) ? '1' : '0'; ?>' === '1') {
        document.querySelectorAll('.tab-btn').forEach(b => {
            b.classList.remove('bg-blue-500', 'text-white');
            b.classList.add('bg-gray-200', 'text-black');
        });
        const stockIoBtn = document.querySelector('[data-tab="stock_io"]');
        if (stockIoBtn) {
            stockIoBtn.classList.remove('bg-gray-200', 'text-black');
            stockIoBtn.classList.add('bg-blue-500', 'text-white');
        }
        document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
        const stockIoTab = document.getElementById('stock_io-tab');
        if (stockIoTab) {
            stockIoTab.classList.remove('hidden');
        }
    }

    function exportToPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        doc.setFontSize(16);
        doc.text('Stock In/Out Report', 20, 20);

        let y = 40;

        // Stock Out
        doc.setFontSize(14);
        doc.text('Stock Out (Sales)', 20, y);
        y += 10;

        <?php if (!empty($transactions)): ?>
            doc.setFontSize(10);
            doc.text('ID, Date, Product, Qty, Price, Total, Seller', 20, y);
            y += 10;
            <?php foreach ($transactions as $t): ?>
                doc.text('<?php echo addslashes($t['id'] . ', ' . date('d/m/Y h:i:s A', strtotime($t['date'])) . ', ' . htmlspecialchars($t['product_name'] ?? 'Unknown') . ', ' . intval($t['quantity']) . ', $' . number_format(floatval($t['price']), 2) . ', $' . number_format(floatval($t['price']) * intval($t['quantity']), 2) . ', ' . htmlspecialchars($t['seller_name'] ?? 'N/A')); ?>', 20, y);
                y += 10;
                if (y > 270) {
                    doc.addPage();
                    y = 20;
                }
            <?php endforeach; ?>
        <?php else: ?>
            doc.text('No stock-out transactions found.', 20, y);
            y += 10;
        <?php endif; ?>

        y += 10;

        // Stock In
        doc.setFontSize(14);
        doc.text('Stock In (Notes)', 20, y);
        y += 10;

        <?php if (!empty($stockIns)): ?>
            doc.setFontSize(10);
            doc.text('Date, Product, Qty, Source, Note', 20, y);
            y += 10;
            <?php foreach ($stockIns as $si): ?>
                doc.text('<?php echo addslashes(date('d/m/Y h:i:s A', strtotime($si['created_at'])) . ', ' . htmlspecialchars($si['product_name'] ?? 'Unknown') . ', ' . intval($si['qty']) . ', ' . htmlspecialchars($si['source_user'] ?? '') . ', ' . htmlspecialchars($si['note'] ?? '')); ?>', 20, y);
                y += 10;
                if (y > 270) {
                    doc.addPage();
                    y = 20;
                }
            <?php endforeach; ?>
        <?php else: ?>
            doc.text('No stock-in entries found.', 20, y);
        <?php endif; ?>

        doc.save('stock_io_report.pdf');
    }
</script>

<?php include __DIR__ . '/footer.php'; ?>