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

<h1 class="text-4xl font-bold text-center mb-8 text-gray-900"><?php echo __('Inventory Management'); ?></h1>

<a href="?action=categories" class="inline-block bg-gradient-to-r from-purple-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:from-purple-600 hover:to-purple-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg mb-6"><?php echo __('Manage Categories'); ?></a>

<style>
@media (max-width: 767px) {
    th, td {
        padding: 8px 4px;
        font-size: 12px;
    }
    th {
        font-size: 10px;
    }
    .bg-gradient-to-r {
        font-size: 12px;
        padding: 6px 8px;
    }
    .w-16 {
        width: 3rem;
        height: 3rem;
    }
}
</style>

<!-- Search and Filter Form -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <div class="flex flex-wrap gap-4 items-end">
        <div class="flex-1 min-w-[200px]">
            <label for="search" class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Search Products'); ?></label>
            <input type="text" id="search" placeholder="Search by product name..." class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div class="min-w-[200px]">
            <label for="category-filter" class="block text-sm font-medium text-gray-700 mb-2"><?php echo __('Filter by Category'); ?></label>
            <select id="category-filter" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                <option value=""><?php echo __('All Categories'); ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo (isset($_GET['category_id']) && $_GET['category_id'] == $category['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button id="clear-filters" class="bg-gradient-to-r from-gray-500 to-gray-600 text-white px-6 py-2 rounded-lg hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">
                <i class="fas fa-times mr-2"></i><?php echo __('Clear'); ?>
            </button>
        </div>
    </div>
</div>

<div class="flex gap-8 items-start flex-wrap">
    <div class="flex-1 min-w-[320px]">
        <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo isset($_GET['low_stock']) ? __('Low Stock Products') : __('Products'); ?> <span class="text-sm font-normal text-gray-500">(<?php echo count($products); ?> <?php echo __('found'); ?>)</span></h2>
        <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-lg">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gradient-to-r from-indigo-500 to-indigo-600 text-white">
                <tr>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Image'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Product'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Category'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Stock'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Price'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Discount'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Status'); ?></th>
                    <th class="px-6 py-4 text-left text-sm font-semibold"><?php echo __('Actions'); ?></th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100">
            <?php foreach ($products as $product): ?>
            <tr class="hover:bg-gray-50 transition-colors duration-200" data-name="<?php echo htmlspecialchars(strtolower($product['name'])); ?>" data-category="<?php echo $product['category_id'] ?? ''; ?>">
                <td class="px-6 py-4"><?php 
                    $src = '';
                    if (!empty($product['image_data'])) {
                        $src = 'data:' . $product['mime_type'] . ';base64,' . base64_encode($product['image_data']);
                    } elseif (!empty($product['image'])) {
                        $src = htmlspecialchars($product['image']);
                    }
                    if ($src): ?><img src="<?php echo $src; ?>" alt="Product Image" class="w-16 h-16 object-cover rounded-lg shadow-md"><?php else: ?><div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center text-gray-400"><?php echo __('No Image'); ?></div><?php endif; ?></td>
                <td class="px-6 py-4 font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></td>
                <td class="px-6 py-4 text-gray-700"><?php echo htmlspecialchars($product['category_name'] ?? __('None')); ?></td>
                <td class="px-6 py-4 text-gray-700"><?php echo htmlspecialchars($product['stock']); ?></td>
                <td class="px-6 py-4 font-semibold text-gray-900">៛ <?php echo number_format( round(($product['price'] ?? 0) * $exchangeRate / 100) * 100 , 0); ?></td>
                <td class="px-6 py-4 text-gray-700"><?php echo htmlspecialchars($product['discount'] ?? 0); ?>%</td>
                <td class="px-6 py-4"><?php echo ($product['is_active'] ?? 1) ? '<span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">' . __('Active') . '</span>' : '<span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm font-medium">' . __('Inactive') . '</span>'; ?></td>
                <td class="px-6 py-4">
                    <!-- Desktop actions -->
                    <div class="hidden md:flex items-center gap-2">
                        <a href="?action=edit_product&id=<?php echo $product['id']; ?>" class="inline-block bg-gradient-to-r from-blue-500 to-blue-600 text-white px-4 py-2 rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg mr-3 text-sm edit-link" data-id="<?php echo $product['id']; ?>"><?php echo __('Edit'); ?></a>
                        <form method="post" action="?action=delete_product" class="inline" onsubmit="return confirm('<?php echo addslashes(__('Delete this product?')); ?>');">
                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                            <button type="submit" class="bg-gradient-to-r from-red-500 to-red-600 text-white px-4 py-2 rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg text-sm"><?php echo __('Delete'); ?></button>
                        </form>
                    </div>
                    <!-- Mobile actions -->
                    <div class="md:hidden relative">
                        <button class="mobile-actions-btn p-1" data-id="<?php echo $product['id']; ?>"><i class="fa-solid fa-caret-down"></i></button>
                        <div class="mobile-actions-menu hidden absolute right-0 top-full bg-white border rounded shadow p-2 z-10" data-id="<?php echo $product['id']; ?>">
                            <a href="?action=edit_product&id=<?php echo $product['id']; ?>" class="block text-blue-600 py-1 text-sm"><?php echo __('Edit'); ?></a>
                            <form method="post" action="?action=delete_product" onsubmit="return confirm('<?php echo addslashes(__('Delete this product?')); ?>');" class="block">
                                <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                <button type="submit" class="text-red-600 py-1 text-sm"><?php echo __('Delete'); ?></button>
                            </form>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php if (empty($products)): ?>
            <p class="text-gray-500 italic text-center mt-4" id="no-products-message"><?php echo __('No products found.'); ?></p>
        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search');
    const categorySelect = document.getElementById('category-filter');
    const clearButton = document.getElementById('clear-filters');
    const productRows = document.querySelectorAll('tbody tr');
    const productCount = document.querySelector('h2 span');
    const noProductsMessage = document.getElementById('no-products-message');

    function applyFilters() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const categoryValue = categorySelect.value;
        let visibleCount = 0;

        productRows.forEach(row => {
            const name = row.dataset.name || '';
            const category = row.dataset.category || '';
            const nameMatch = name.includes(searchTerm);
            const categoryMatch = categoryValue === '' || category === categoryValue;

            if (nameMatch && categoryMatch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Update count
        if (productCount) {
            productCount.textContent = `(${visibleCount} found)`;
        }

        // Show/hide no products message
        if (noProductsMessage) {
            if (visibleCount === 0) {
                noProductsMessage.style.display = 'block';
            } else {
                noProductsMessage.style.display = 'none';
            }
        }
    }

    searchInput.addEventListener('input', applyFilters);
    categorySelect.addEventListener('change', applyFilters);

    clearButton.addEventListener('click', function() {
        searchInput.value = '';
        categorySelect.value = '';
        applyFilters();
    });

    // Initial apply to set count
    applyFilters();
});

// Handle edit link clicks
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const id = this.dataset.id;
            fetch(`?action=edit_product&id=${id}&partial=1`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('edit-product-content').innerHTML = html;
                    const editPanel = document.getElementById('edit-product-panel');
                    const overlay = document.getElementById('panel-overlay');
                    editPanel.classList.remove('translate-x-full');
                    overlay.classList.remove('hidden');
                    // Run the toggle script for image type
                    const sel = document.getElementById('modal_image_type_select');
                    const urlDiv = document.getElementById('modal_image_url_div');
                    const uploadDiv = document.getElementById('modal_image_upload_div');
                    function toggleImageType() {
                        if (!sel) return;
                        if (sel.value === 'upload') {
                            if (urlDiv) urlDiv.style.display = 'none';
                            if (uploadDiv) uploadDiv.style.display = 'block';
                        } else {
                            if (urlDiv) urlDiv.style.display = 'block';
                            if (uploadDiv) uploadDiv.style.display = 'none';
                        }
                    }
                    if (sel) {
                        sel.addEventListener('change', toggleImageType);
                        toggleImageType(); // initial
                    }
                    // Currency buttons
                    const currencyBtns = document.querySelectorAll('#modal_edit_form .currency-btn');
                    const currencyInput = document.querySelector('#modal_edit_form input[name="currency"]');
                    const currencySymbol = document.getElementById('modal_currency_symbol');
                    const priceInput = document.querySelector('#modal_edit_form input[name="price"]');
                    let currentCurrency = currencyInput ? currencyInput.value : 'usd';
                    currencyBtns.forEach(btn => {
                        btn.addEventListener('click', function() {
                            const newCurrency = this.dataset.currency;
                            if (newCurrency !== currentCurrency && priceInput) {
                                const currentPrice = parseFloat(priceInput.value) || 0;
                                if (currentCurrency === 'usd' && newCurrency === 'riel') {
                                    priceInput.value = (currentPrice * window.EXCHANGE_RATE).toFixed(2);
                                } else if (currentCurrency === 'riel' && newCurrency === 'usd') {
                                    priceInput.value = (currentPrice / window.EXCHANGE_RATE).toFixed(2);
                                }
                                currentCurrency = newCurrency;
                            }
                            currencyBtns.forEach(b => {
                                b.classList.remove('bg-blue-500', 'text-white', 'active');
                                b.classList.add('bg-gray-300', 'text-gray-700');
                            });
                            this.classList.remove('bg-gray-300', 'text-gray-700');
                            this.classList.add('bg-blue-500', 'text-white', 'active');
                            if (currencyInput) currencyInput.value = this.dataset.currency;
                            if (currencySymbol) {
                                currencySymbol.textContent = this.dataset.currency === 'usd' ? '$' : '៛';
                            }
                        });
                    });
                    // Set initial active
                    currencyBtns.forEach(btn => {
                        if (btn.dataset.currency === currentCurrency) {
                            btn.classList.remove('bg-gray-300', 'text-gray-700');
                            btn.classList.add('bg-blue-500', 'text-white', 'active');
                        } else {
                            btn.classList.remove('bg-blue-500', 'text-white', 'active');
                            btn.classList.add('bg-gray-300', 'text-gray-700');
                        }
                    });
                })
                .catch(error => console.error('Error loading edit form:', error));
        });
    });
});
</script>

<?php if (isset($_GET['add'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const panel = document.getElementById('add-product-panel');
    const overlay = document.getElementById('panel-overlay');
    if (panel && overlay) {
        panel.classList.remove('translate-x-full');
        overlay.classList.remove('hidden');
    }
});
</script>
<?php endif; ?>

<a href="?action=dashboard" class="inline-block mt-8 bg-gradient-to-r from-gray-500 to-gray-600 text-white px-6 py-3 rounded-lg hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('Back to Dashboard'); ?></a>

<?php include __DIR__ . '/../footer.php'; ?>