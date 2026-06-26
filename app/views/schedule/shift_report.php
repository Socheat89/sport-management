<?php include __DIR__ . '/../header.php'; ?>

<!-- Shift Report -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
    <h2 class="text-xl font-bold mb-4 text-gray-800"><?php echo __('Shift Report'); ?></h2>
    
    <!-- Filter Form -->
    <form method="GET" action="" class="mb-4">
        <input type="hidden" name="action" value="shift_report">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="date_from" class="block text-sm font-medium text-gray-700"><?php echo __('Date From'); ?></label>
                <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div>
                <label for="date_to" class="block text-sm font-medium text-gray-700"><?php echo __('Date To'); ?></label>
                <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div class="flex items-end">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    <?php echo __('Filter'); ?>
                </button>
                <a href="?action=shift_report" class="ml-2 bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    <?php echo __('Clear'); ?>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Sales Summary -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow">
        <h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Total Sales Value'); ?></h3>
        <p class="text-3xl font-bold text-green-600">$<?php echo number_format(array_sum(array_column($shiftTotals, 'total_sales')), 2); ?></p>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow">
        <h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Total Shifts'); ?></h3>
        <p class="text-3xl font-bold text-blue-600"><?php echo count($shiftTotals); ?></p>
    </div>
</div>

<!-- Shift Sales Summary -->
<div class="bg-white p-6 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Shift Sales Summary'); ?></h2>
    <div class="overflow-x-auto">
        <table class="min-w-full table-auto">
            <thead>
                <tr class="bg-gray-100">
                    <th class="px-4 py-2 text-left"><?php echo __('Shift Name'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Start Time'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('End Time'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Status'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Total Sales'); ?></th>
                    <th class="px-4 py-2 text-left"><?php echo __('Number of Sales'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shiftTotals as $shiftTotal): ?>
                    <tr class="border-b">
                        <td class="px-4 py-2"><?php echo htmlspecialchars($shiftTotal['shift']['name']); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($shiftTotal['shift']['start_time']); ?></td>
                        <td class="px-4 py-2"><?php echo htmlspecialchars($shiftTotal['shift']['end_time']); ?></td>
                        <td class="px-4 py-2"><?php echo $shiftTotal['shift']['is_active'] ? 'Active' : 'Inactive'; ?></td>
                        <td class="px-4 py-2">$<?php echo number_format($shiftTotal['total_sales'], 2); ?></td>
                        <td class="px-4 py-2"><?php echo $shiftTotal['sales_count']; ?></td>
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