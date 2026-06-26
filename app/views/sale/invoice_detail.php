<?php include __DIR__ . '/../header.php'; ?>

<div class="bg-white p-6 rounded-xl shadow-lg">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Invoice Details - <?php echo date('d-m-Y', strtotime($date)); ?></h2>
        <a href="?action=invoice" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">Back to Invoices</a>
    </div>
    
    <div class="mb-6">
        <p class="text-lg"><strong>Total Items:</strong> <?php echo $totalQty; ?></p>
        <p class="text-lg"><strong>Total Amount:</strong> $<?php echo number_format($totalAmount, 2); ?></p>
    </div>
    
    <div class="flex justify-end mb-4">
        <button class="return-all-btn bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Return All Items</button>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-100">
                    <th class="px-4 py-2 text-left">Time</th>
                    <th class="px-4 py-2 text-left">Product</th>
                    <th class="px-4 py-2 text-left">Quantity</th>
                    <th class="px-4 py-2 text-left">Price</th>
                    <th class="px-4 py-2 text-left">Total</th>
                    <th class="px-4 py-2 text-left">Seller</th>
                    <th class="px-4 py-2 text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $trans): ?>
                    <tr class="border-b">
                        <td class="px-4 py-2"><?php echo date('g:i A', strtotime($trans['date'])); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($trans['product_name'] ?? 'Unknown'); ?> (ID: <?php echo $trans['product_id']; ?>)</td>
                        <td class="px-4 py-2"><?php echo $trans['quantity']; ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($trans['price'], 2); ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($trans['quantity'] * $trans['price'], 2); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars(isset($trans['seller_name']) ? $trans['seller_name'] : 'N/A'); ?></td>
                        <td class="px-4 py-2">
                            <button class="return-btn bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 text-sm" data-id="<?php echo $trans['id']; ?>" data-product-id="<?php echo $trans['product_id']; ?>" data-qty="<?php echo $trans['quantity']; ?>">Return</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media (max-width: 767px) {
    td {
        white-space: nowrap;
        font-size: 12px;
        padding: 8px 4px;
    }
    th {
        font-size: 10px;
        padding: 8px 4px;
    }
    .return-btn {
        font-size: 10px;
        padding: 4px 6px;
    }
}
tbody tr:nth-child(even) {
    background-color: #f9f9f9;
}
td {
    font-weight: 500;
    line-height: 1.4;
}
th {
    font-weight: 600;
    background-color: #e5e7eb !important;
}
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.addEventListener('click', function(e){
            var btn = e.target.closest('.return-btn');
            if (btn) {
                var id = btn.getAttribute('data-id');
                var productId = btn.getAttribute('data-product-id');
                var qty = btn.getAttribute('data-qty');
                if (confirm('Are you sure you want to return this item? Stock will be restored.')) {
                    fetch('?action=return_transaction', {
                        method: 'POST',
                        headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
                        body: JSON.stringify({id: id, product_id: productId, quantity: qty})
                    }).then(function(r){ return r.json(); }).then(function(data){
                        if (data && data.success) {
                            showToast('Item returned successfully', 'success');
                            setTimeout(function(){ window.location.reload(); }, 1000);
                        } else {
                            showToast(data.message || 'Return failed', 'error');
                        }
                    }).catch(function(){ showToast('Request failed', 'error'); });
                }
            }
        });

        document.addEventListener('click', function(e){
            var btn = e.target.closest('.return-all-btn');
            if (btn) {
                const returnBtns = document.querySelectorAll('.return-btn');
                if (returnBtns.length === 0) return;
                if (confirm('Are you sure you want to return all items in this invoice? Stock will be restored for all.')) {
                    let promises = [];
                    returnBtns.forEach(function(rbtn) {
                        var id = rbtn.getAttribute('data-id');
                        var productId = rbtn.getAttribute('data-product-id');
                        var qty = rbtn.getAttribute('data-qty');
                        promises.push(
                            fetch('?action=return_transaction', {
                                method: 'POST',
                                headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
                                body: JSON.stringify({id: id, product_id: productId, quantity: qty})
                            }).then(r => r.json())
                        );
                    });
                    Promise.all(promises).then(function(results) {
                        let successCount = 0;
                        let errors = [];
                        results.forEach(function(data, index) {
                            if (data && data.success) {
                                successCount++;
                            } else {
                                errors.push(data.message || 'Return failed for item ' + (index + 1));
                            }
                        });
                        if (successCount === results.length) {
                            showToast('All items returned successfully', 'success');
                        } else {
                            showToast('Some returns failed: ' + errors.join(', '), 'error');
                        }
                        setTimeout(function(){ window.location.reload(); }, 1000);
                    }).catch(function(){
                        showToast('Request failed', 'error');
                    });
                }
            }
        });

        function showToast(message, type) {
            alert(message);
        }
    });
</script>

<?php include __DIR__ . '/../footer.php'; ?>