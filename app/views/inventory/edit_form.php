<?php
// Partial form for editing a product. This file outputs only the <form> so it can be
// included in the full page (`edit.php`) or returned via AJAX for the modal.
?>
<form method="post" action="?action=edit_product" enctype="multipart/form-data" id="modal_edit_form" class="space-y-4">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($product['id']); ?>">
    <div>
        <label class="block text-sm font-medium text-gray-700">ឈ្មោះផលិតផល</label>
        <input class="w-full px-3 py-2 border rounded-lg" type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">ស្តុកបច្ចុប្បន្ន</label>
        <input class="w-full px-3 py-2 border rounded-lg bg-gray-100" type="number" name="current_stock" value="<?php echo htmlspecialchars($product['stock']); ?>" readonly>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">បន្ថែមស្តុកថ្មី</label>
        <input class="w-full px-3 py-2 border rounded-lg" type="number" name="add_stock" value="0" min="0" required>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">ប្រភេទ</label>
        <select name="category_id" class="w-full px-3 py-2 border rounded-lg">
            <option value="">ជ្រើសប្រភេទ</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo $category['id']; ?>" <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">ប្រភេទរូបភាព</label>
        <select name="image_type" id="modal_image_type_select" class="w-full px-3 py-2 border rounded-lg">
            <option value="url" <?php echo (empty($product['image_data']) && !empty($product['image'])) ? 'selected' : ''; ?>>URL</option>
            <option value="upload" <?php echo (!empty($product['image_data'])) ? 'selected' : ''; ?>>ផ្ទុក</option>
        </select>
    </div>
    <div id="modal_image_url_div" class="<?php echo (!empty($product['image_data'])) ? 'hidden' : ''; ?>">
        <label class="block text-sm font-medium text-gray-700">URL រូបភាព</label>
        <input class="w-full px-3 py-2 border rounded-lg" type="url" name="image_url" value="<?php echo (empty($product['image_data']) && !empty($product['image'])) ? htmlspecialchars($product['image']) : ''; ?>" placeholder="https://example.com/image.jpg">
        <?php if (empty($product['image_data']) && !empty($product['image'])): ?>
            <p class="text-sm text-gray-500 mt-2">URL បច្ចុប្បន្ន: <?php echo htmlspecialchars($product['image']); ?></p>
        <?php endif; ?>
    </div>
    <div id="modal_image_upload_div" class="<?php echo (empty($product['image_data'])) ? 'hidden' : ''; ?>">
        <label class="block text-sm font-medium text-gray-700">ផ្ទុករូបភាព</label>
        <input class="w-full px-3 py-2 border rounded-lg" type="file" name="image_file" accept="image/*">
        <?php if (!empty($product['image_data'])): ?>
            <p class="mt-2">រូបភាពបច្ចុប្បន្ន: <img src="data:<?php echo htmlspecialchars($product['mime_type']); ?>;base64,<?php echo base64_encode($product['image_data']); ?>" alt="Current" class="w-12 h-12 object-cover rounded"></p>
        <?php endif; ?>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">តម្លៃ</label>
        <div class="flex items-center gap-2">
            <?php
            // Show price in Riel by default when editing existing product (inventory list shows Riel).
            $isEdit = !empty($product) && !empty($product['id']);
            if ($isEdit) {
                    // Convert stored USD price to Riel for display in edit modal
                    $displayPrice = round(($product['price'] ?? 0) * (float)($_SESSION['exchange_rate'] ?? 4000), 2);
                $defaultCurrency = 'riel';
            } else {
                $displayPrice = htmlspecialchars($product['price'] ?? 0);
                $defaultCurrency = 'usd';
            }
            ?>
            <input class="flex-1 px-3 py-2 border rounded-lg" type="number" name="price" step="0.01" min="0" value="<?php echo $displayPrice; ?>" required>
            <span id="modal_currency_symbol"><?php echo ($defaultCurrency === 'usd') ? '$' : '៛'; ?></span>
            <input type="hidden" name="currency" value="<?php echo $defaultCurrency; ?>">
            <button type="button" class="currency-btn px-3 py-2 <?php echo ($defaultCurrency === 'usd') ? 'bg-blue-500 text-white active' : 'bg-gray-300 text-gray-700'; ?> rounded-lg" data-currency="usd">$</button>
            <button type="button" class="currency-btn px-3 py-2 <?php echo ($defaultCurrency === 'riel') ? 'bg-blue-500 text-white active' : 'bg-gray-300 text-gray-700'; ?> rounded-lg" data-currency="riel">៛</button>
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">បញ្ចុះតម្លៃ (%)</label>
        <input class="w-full px-3 py-2 border rounded-lg" type="number" name="discount" min="0" max="100" value="<?php echo htmlspecialchars($product['discount'] ?? 0); ?>" required>
    </div>
    <div class="flex items-center gap-2">
        <input type="checkbox" name="is_active" id="modal_is_active" <?php echo ($product['is_active'] ?? 1) ? 'checked' : ''; ?> class="h-4 w-4">
        <label for="modal_is_active" class="text-sm text-gray-700">សកម្ម</label>
    </div>
    <div class="flex gap-3 items-center">
        <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded-md">ធ្វើបច្ចុប្បន្នភាព</button>
        <button type="button" onclick="closeEditPanel()" class="bg-gray-300 text-gray-800 px-4 py-2 rounded-md">បោះបង់</button>
    </div>
</form>

<script>
(function(){
    var sel = document.getElementById('modal_image_type_select');
    var urlDiv = document.getElementById('modal_image_url_div');
    var uploadDiv = document.getElementById('modal_image_upload_div');
    function toggle(){
        if(!sel) return;
        if(sel.value === 'upload'){
            if(urlDiv) urlDiv.style.display = 'none';
            if(uploadDiv) uploadDiv.style.display = '';
        } else {
            if(urlDiv) urlDiv.style.display = '';
            if(uploadDiv) uploadDiv.style.display = 'none';
        }
    }
    if (sel) sel.addEventListener('change', toggle);
    toggle();

    // Currency buttons
    const currencyBtns = document.querySelectorAll('#modal_edit_form .currency-btn');
    const currencyInput = document.querySelector('#modal_edit_form input[name="currency"]');
    const currencySymbol = document.getElementById('modal_currency_symbol');
    const priceInput = document.querySelector('#modal_edit_form input[name="price"]');
    let currentCurrency = '<?php echo $isEdit ? 'riel' : ($product['currency'] ?? 'usd'); ?>';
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
})();
</script>
