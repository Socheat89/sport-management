<?php include __DIR__ . '/../header.php'; ?>

<?php
require_once __DIR__ . '/../models/Setting.php';
$setting = new Setting();
$currency = $setting->getValue('table_booking_currency') ?? 'usd';
function formatCurrency($amount, $curr) {
    if ($curr === 'riel') {
        return '៛' . number_format($amount, 2);
    } else {
        return '$' . number_format($amount, 2);
    }
}
?>

<!-- Shift Close Summary -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-6">
	<h2 class="text-xl font-bold mb-2 text-gray-800"><?php echo __('Shift Close Report'); ?></h2>
	<?php if (!empty($shift)): ?>
		<p class="text-gray-600"><?php echo __('Shift'); ?>: <?php echo htmlspecialchars($shift['name']); ?> (ID: <?php echo intval($shift['id']); ?>)</p>
		<p class="text-gray-600"><?php echo __('Start'); ?>: <?php echo htmlspecialchars($shift['start_time']); ?> — <?php echo __('End'); ?>: <?php echo htmlspecialchars($shift['end_time']); ?></p>
	<?php else: ?>
		<p class="text-gray-600"><?php echo __('No shift selected — showing recent data'); ?></p>
	<?php endif; ?>
</div>

<!-- Totals -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
	<div class="bg-white p-6 rounded-xl shadow-lg">
		<h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('POS Sales Total'); ?></h3>
		<p class="text-2xl font-bold text-green-600"><?php echo formatCurrency($totalPos, 'riel'); ?></p>
	</div>
	<div class="bg-white p-6 rounded-xl shadow-lg">
		<h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Table Sales Total'); ?></h3>
		<p class="text-2xl font-bold text-blue-600"><?php echo formatCurrency($totalTable, $currency); ?></p>
	</div>
	<div class="bg-white p-6 rounded-xl shadow-lg">
		<h3 class="text-lg font-semibold text-gray-800 mb-2"><?php echo __('Grand Total'); ?></h3>
		<p class="text-2xl font-bold text-purple-600"><?php echo formatCurrency($grandTotal, $currency); ?></p>
	</div>
</div>

<!-- POS Transactions -->
<div class="bg-white p-6 rounded-xl shadow-lg mb-8">
	<h2 class="text-2xl font-bold mb-4 text-gray-800"><?php echo __('POS Transactions'); ?></h2>
	<div class="overflow-x-auto">
		<table class="min-w-full table-auto">
			<thead>
				<tr class="bg-gray-100">
					<th class="px-4 py-2 text-left"><?php echo __('Date'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Receipt'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Product'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Qty'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Price'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Total'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Seller'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Table ID'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if (!empty($transactions)): ?>
					<?php foreach ($transactions as $t): ?>
						<tr class="border-b">
							<td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($t['date'] ?? $t['created_at'] ?? 'now')); ?></td>
							<td class="px-4 py-2"><?php echo htmlspecialchars($t['receipt_number'] ?? ''); ?></td>
							<td class="px-4 py-2"><?php echo htmlspecialchars($t['product_name'] ?? 'Unknown'); ?></td>
							<td class="px-4 py-2"><?php echo intval($t['quantity'] ?? 1); ?></td>
							<td class="px-4 py-2"><?php echo formatCurrency(floatval($t['price'] ?? 0), 'riel'); ?></td>
							<td class="px-4 py-2"><?php echo formatCurrency((floatval($t['price'] ?? 0) * intval($t['quantity'] ?? 1)), 'riel'); ?></td>
							<td class="px-4 py-2"><?php echo htmlspecialchars($t['seller_name'] ?? ''); ?></td>
							<td class="px-4 py-2"><?php echo htmlspecialchars($t['table_id'] ?? ''); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else: ?>
					<tr><td class="px-4 py-2" colspan="8"><?php echo __('No POS transactions found for this shift.'); ?></td></tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<!-- Table Sales -->
<div class="bg-white p-6 rounded-xl shadow-lg">
	<h2 class="text-2xl font-bold mb-4 text-gray-800"><?php echo __('Table Sales / Bookings'); ?></h2>
	<div class="overflow-x-auto">
		<table class="min-w-full table-auto">
			<thead>
				<tr class="bg-gray-100">
					<th class="px-4 py-2 text-left"><?php echo __('Start Time'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Stop Time'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Table'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Duration (min)'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Price/Hour'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Total'); ?></th>
					<th class="px-4 py-2 text-left"><?php echo __('Processed By'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if (!empty($tableSales)): ?>
					<?php foreach ($tableSales as $sale): ?>
						<tr class="border-b">
							<td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($sale['start_time'])); ?></td>
							<td class="px-4 py-2"><?php echo date('d-m-Y g:i A', strtotime($sale['stop_time'] ?? $sale['created_at'] ?? 'now')); ?></td>
							<td class="px-4 py-2"><?php echo htmlspecialchars($sale['table_name'] ?? ''); ?> (<?php echo intval($sale['table_id'] ?? 0); ?>)</td>
							<td class="px-4 py-2"><?php echo intval($sale['duration_minutes'] ?? 0); ?></td>
							<td class="px-4 py-2"><?php echo formatCurrency(floatval($sale['price_per_hour'] ?? 0), $currency); ?></td>
							<td class="px-4 py-2"><?php echo formatCurrency(floatval($sale['total_price'] ?? 0), $currency); ?></td>
							<td class="px-4 py-2"><?php echo htmlspecialchars($sale['processed_by'] ?? ''); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else: ?>
					<tr><td class="px-4 py-2" colspan="7"><?php echo __('No table sales found for this shift.'); ?></td></tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<!-- Close Shift Button -->
<?php if (!empty($shift) && !empty($_SESSION['schedule_session'])): ?>
<div class="bg-white p-6 rounded-xl shadow-lg mt-6">
	<h2 class="text-2xl font-bold mb-4 text-gray-800"><?php echo __('Close Shift'); ?></h2>
	<p class="text-gray-600 mb-4"><?php echo __('Closing this shift will stop all running tables, record their sales, and archive them so they are not visible in future shifts. The data will remain in the database.'); ?></p>
	<div class="flex gap-4">
		<a href="?action=shift_close_receipt<?php echo $shiftId ? '&shift_id=' . intval($shiftId) : ''; ?>" target="_blank" class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition duration-200">
			<i class="fas fa-print mr-2"></i><?php echo __('Print Receipt'); ?>
		</a>
		<a href="?action=close_schedule_session" class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-red-700 transition duration-200">
			<?php echo __('Close Shift and Archive Tables'); ?>
		</a>
	</div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../footer.php'; ?>
