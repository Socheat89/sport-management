<?php include __DIR__ . '/../header.php'; ?>

<?php
// Get price settings for display
if (!class_exists('Setting')) {
    require_once __DIR__ . '/../models/Setting.php';
}
$setting = new Setting();
$bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
$exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
$currencySymbol = $bookingCurrency === 'riel' ? '៛' : '$';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-3xl font-bold text-gray-800">បញ្ចីតារាង</h1>
</div>

<?php if (!empty($tableSales)): ?>
<div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
    <h2 class="text-xl font-semibold mb-6 text-gray-800">បញ្ចីការលក់តារាងទាំងអស់</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border-collapse">
            <thead class="bg-gray-50 sticky top-0">
                <tr>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ឈ្មោះតារាង</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ប្រភេទកីឡា</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ប្រភេទថ្ងៃ</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ពេលចាប់ផ្ដើម</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">រយៈពេល</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">តម្លៃប្រចាំម៉ោង</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">តម្លៃសរុប</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ដំណើរការដោយ</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ពេលបញ្ចប់</th>
                    <th class="px-6 py-3 border-b-2 border-gray-200 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">សកម្មភាព</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($tableSales as $sale): ?>
                    <tr class="hover:bg-gray-50 transition duration-150">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($sale['table_name'] ?? ''); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($sale['sport_type'] ?? ''); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo ($sale['day_type'] ?? 'normal') === 'holiday' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'; ?>">
                                <?php echo htmlspecialchars(ucfirst($sale['day_type'] ?? 'normal')); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($sale['start_time'] ?? ''); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($sale['duration_minutes'] ?? 0); ?> នាទី</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $currencySymbol . number_format($sale['price_per_hour'] ?? 0, 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900"><?php echo $currencySymbol . number_format($sale['total_price'] ?? 0, 2); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($sale['processed_by'] ?? ''); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($sale['stop_time'] ?? ''); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <button onclick="printReceipt(<?php echo $sale['id']; ?>)" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150" title="ព្រីនបង្កាន់ដៃ (Print Receipt)">
                                <i class="fas fa-print mr-2"></i>ព្រីន
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="bg-white p-8 rounded-xl shadow-lg border border-gray-200 text-center">
    <div class="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
        <i class="fas fa-table text-3xl text-gray-400"></i>
    </div>
    <h3 class="text-lg font-medium text-gray-900 mb-2">មិនមានការលក់តារាងណាមួយទេ</h3>
</div>
<?php endif; ?>

<script>
function printReceipt(saleId) {
    // Open print receipt for this sale
    window.open('?action=print_table_sale_receipt&id=' + saleId, '_blank');
}
</script>

<?php include __DIR__ . '/../footer.php'; ?>