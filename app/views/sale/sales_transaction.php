<?php include __DIR__ . '/../header.php'; ?>

<div class="bg-white p-6 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Sales Transactions'); ?></h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-100">
                    <th class="px-4 py-2 text-left"><?php echo __('ID'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Date'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Product ID'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Quantity'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Price'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Total'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Seller'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $trans): ?>
                    <tr class="border-b">
                        <td class="px-4 py-2"><?php echo $trans['id']; ?></td>
                        <td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($trans['date'])); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($trans['product_name'] ?? 'Unknown'); ?> (<?php echo $trans['product_id']; ?>)</td>
                        <td class="px-4 py-2"><?php echo $trans['quantity']; ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($trans['price'], 2); ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($trans['quantity'] * $trans['price'], 2); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars(isset($trans['seller_name']) ? $trans['seller_name'] : 'N/A'); ?></td>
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
}
</style>

<?php include __DIR__ . '/../footer.php'; ?>