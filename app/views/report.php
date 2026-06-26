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
        <button class="tab-btn px-4 py-2 <?php echo $showStock ? 'bg-gray-200 text-black' : 'bg-blue-500 text-white'; ?> rounded" data-tab="overview"><i class="fas fa-tachometer-alt mr-2"></i><?php echo __('Overview'); ?></button>
        <button class="tab-btn px-4 py-2 <?php echo $showStock ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black'; ?> rounded" data-tab="stock"><i class="fas fa-boxes mr-2"></i><?php echo __('Stock Report'); ?></button>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Low Stock Alert -->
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

        <!-- Stock Report -->
        <div class="bg-white p-6 rounded-xl shadow-lg">
            <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Stock Report'); ?></h2>
            <div class="overflow-x-auto">
                <table class="min-w-full table-auto">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-4 py-2 text-left"><?php echo __('Product'); ?></th>
                            <th class="px-4 py-2 text-left"><?php echo __('Stock'); ?></th>
                            <th class="px-4 py-2 text-left"><?php echo __('Price'); ?></th>
                            <th class="px-4 py-2 text-left"><?php echo __('Value'); ?></th>
                            <th class="px-4 py-2 text-left"><?php echo __('Sold Qty'); ?></th>
                            <th class="px-4 py-2 text-left"><?php echo __('Sales'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr class="border-b">
                                <td class="px-4 py-2"><?php echo htmlspecialchars($product['name']); ?></td>
                                <td class="px-4 py-2"><?php echo $product['stock']; ?></td>
                                <td class="px-4 py-2">៛ <?php echo number_format( round(($product['price'] ?? 0) * $exchangeRate / 100) * 100 , 0); ?></td>
                                <td class="px-4 py-2">៛ <?php echo number_format( round(($product['stock'] * $product['price']) * $exchangeRate / 100) * 100 , 0); ?></td>
                                <td class="px-4 py-2"><?php echo intval($product['sold_qty'] ?? 0); ?></td>
                                <td class="px-4 py-2">៛ <?php echo number_format( round((($product['sales_total'] ?? 0) * $exchangeRate) / 100) * 100 , 0); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-100 font-bold">
                            <td colspan="3" class="px-4 py-2 text-right underline"><?php echo __('Total'); ?></td>
                            <td class="px-4 py-2">៛ <?php echo number_format( round($totalStockValue * $exchangeRate / 100) * 100 , 0); ?></td>
                            <td class="px-4 py-2"><?php echo intval($totalSoldQty ?? 0); ?></td>
                            <td class="px-4 py-2">៛ <?php echo number_format( round(($totalSalesValue ?? 0) * $exchangeRate / 100) * 100 , 0); ?></td>
                        </tr>
                    </tfoot>
                </table>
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
</script>

<?php include __DIR__ . '/footer.php'; ?>