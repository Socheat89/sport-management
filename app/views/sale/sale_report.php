<?php include __DIR__ . '/../header.php'; ?>

<!-- Date Filter -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <h2 class="text-xl font-bold mb-4 text-gray-800"><?php echo __('Filter Sale Reports'); ?></h2>
    <form method="GET" action="?action=sale_report" class="flex flex-col md:flex-row gap-4 items-start md:items-end">
        <input type="hidden" name="action" value="sale_report">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><?php echo __('Start Date'); ?></label>
            <input type="date" name="start" value="<?php echo htmlspecialchars($start); ?>" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><?php echo __('End Date'); ?></label>
            <input type="date" name="end" value="<?php echo htmlspecialchars($end); ?>" class="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg font-semibold transition-colors"><?php echo __('Filter'); ?></button>
    </form>
</div>

<!-- Sales Summary -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow">
        <h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Total Sales Value'); ?></h3>
        <p class="text-3xl font-bold text-green-600">$<?php echo number_format($totalSales, 2); ?></p>
    </div>
</div>

<!-- Sales Transactions -->
<div class="bg-white p-6 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Table Sales Transactions'); ?> (<?php echo htmlspecialchars($start); ?> to <?php echo htmlspecialchars($end); ?>)</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-100">
                    <th class="px-4 py-2 text-left"><?php echo __('Start Time'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Stop Time'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Table'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Sport'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Day Type'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Duration (min)'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Price/Hour'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Total'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Processed By'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Shift ID'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tableSales as $sale): ?>
                    <tr class="border-b">
                        <td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($sale['start_time'])); ?></td>
                        <td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($sale['stop_time'])); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($sale['table_name']); ?> (<?php echo $sale['table_id']; ?>)</td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($sale['sport_type']); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($sale['day_type']); ?></td>
                        <td class="px-4 py-2"><?php echo $sale['duration_minutes']; ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($sale['price_per_hour'], 2); ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($sale['total_price'], 2); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($sale['processed_by'] ?? 'N/A'); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($sale['shift_id'] ?? 'N/A'); ?></td>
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