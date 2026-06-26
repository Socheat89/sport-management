<?php include __DIR__ . '/../header.php'; ?>

<style>
.main-content .container {
    max-width: none;
    padding: 1rem;
}
.main-content {
    margin-left: 18rem; /* w-72 is 18rem */
}
</style>

<div class="flex items-center justify-between mb-8">
    <h1 class="text-4xl font-bold text-gray-900">Add New Product</h1>
    <a href="?action=inventory" class="inline-block bg-gradient-to-r from-gray-500 to-gray-600 text-white px-6 py-3 rounded-lg hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">Back to Inventory</a>
</div>

<div class="bg-white p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
    <form action="?action=add_product" method="post" enctype="multipart/form-data" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Product Name</label>
                <input type="text" id="name" name="name" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label for="stock" class="block text-sm font-medium text-gray-700">Stock Quantity</label>
                <div class="flex items-center space-x-2">
                    <input type="number" id="stock" name="stock" min="0" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    <div class="flex items-center space-x-1">
                        <button type="button" class="stock-btn px-3 py-2 bg-blue-500 text-white rounded text-sm" data-stock="1">ដប (Bottle)</button>
                        <button type="button" class="stock-btn px-3 py-2 bg-gray-300 text-gray-700 rounded text-sm" data-stock="24">កេស (Case)</button>
                    </div>
                </div>
            </div>
            <div>
                <label for="category_id" class="block text-sm font-medium text-gray-700">Category</label>
                <select id="category_id" name="category_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="price" class="block text-sm font-medium text-gray-700">Price</label>
                <div class="flex items-center space-x-2">
                    <input type="number" id="price" name="price" step="0.01" min="0" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                    <span id="currency-symbol">$</span>
                    <div class="flex items-center space-x-1">
                        <button type="button" class="currency-btn px-3 py-2 bg-blue-500 text-white rounded text-sm" data-currency="usd">USD</button>
                        <button type="button" class="currency-btn px-3 py-2 bg-gray-300 text-gray-700 rounded text-sm" data-currency="riel">Riel</button>
                    </div>
                </div>
                <input type="hidden" name="currency" value="usd" id="currency-input">
            </div>
            <div>
                <label for="discount" class="block text-sm font-medium text-gray-700">Discount (%)</label>
                <input type="number" id="discount" name="discount" min="0" max="100" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <div class="mt-2">
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                        <span class="ml-2">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Image</label>
            <div class="space-y-4">
                <div>
                    <label class="inline-flex items-center">
                        <input type="radio" name="image_type" value="upload" checked class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                        <span class="ml-2">Upload Image</span>
                    </label>
                    <input type="file" name="image_file" accept="image/*" class="ml-4">
                </div>
                <div>
                    <label class="inline-flex items-center">
                        <input type="radio" name="image_type" value="url" class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                        <span class="ml-2">Image URL</span>
                    </label>
                    <input type="url" name="image_url" placeholder="https://example.com/image.jpg" class="ml-4 w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" disabled>
                </div>
            </div>
        </div>

        <div class="flex justify-end space-x-4">
            <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">Add Product</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Currency buttons
    document.querySelectorAll('.currency-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const newCurrency = this.dataset.currency;
            const priceInput = document.getElementById('price');
            const currencyInput = document.getElementById('currency-input');
            const symbol = document.getElementById('currency-symbol');
            let currentCurrency = currencyInput ? currencyInput.value : 'usd';
            if (newCurrency !== currentCurrency && priceInput) {
                const currentPrice = parseFloat(priceInput.value) || 0;
                if (currentCurrency === 'usd' && newCurrency === 'riel') {
                    priceInput.value = (currentPrice * window.EXCHANGE_RATE).toFixed(2);
                } else if (currentCurrency === 'riel' && newCurrency === 'usd') {
                    priceInput.value = (currentPrice / window.EXCHANGE_RATE).toFixed(2);
                }
                currentCurrency = newCurrency;
                if (currencyInput) currencyInput.value = newCurrency;
            }
            document.querySelectorAll('.currency-btn').forEach(b => b.classList.remove('bg-blue-500', 'text-white').add('bg-gray-300', 'text-gray-700'));
            this.classList.remove('bg-gray-300', 'text-gray-700').add('bg-blue-500', 'text-white');
            if (symbol) {
                symbol.textContent = newCurrency === 'usd' ? '$' : '៛';
            }
        });
    });

    // Stock buttons
    document.querySelectorAll('.stock-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.stock-btn').forEach(b => b.classList.remove('bg-blue-500', 'text-white').add('bg-gray-300', 'text-gray-700'));
            this.classList.remove('bg-gray-300', 'text-gray-700').add('bg-blue-500', 'text-white');
            document.getElementById('stock').value = this.dataset.stock;
        });
    });

    // Image type radio buttons
    document.querySelectorAll('input[name="image_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const urlInput = document.querySelector('input[name="image_url"]');
            if (this.value === 'url') {
                urlInput.disabled = false;
            } else {
                urlInput.disabled = true;
                urlInput.value = '';
            }
        });
    });
});
</script>

<?php include __DIR__ . '/../footer.php'; ?>