<?php include __DIR__ . '/../header.php'; ?>

<div class="bg-white p-6 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold mb-6 text-gray-800"><?php echo __('Invoices'); ?></h2>
    <div class="space-y-4">
        <?php foreach ($invoices as $date => $items): ?>
            <?php
            $totalAmount = 0;
            $totalQty = 0;
            foreach ($items as $item) {
                $totalAmount += $item['price'] * $item['quantity'];
                $totalQty += $item['quantity'];
            }
            ?>
            <div class="border border-gray-200 rounded-lg p-4 cursor-pointer hover:bg-gray-50 transition-colors" onclick="window.location.href='?action=invoice_detail&date=<?php echo $date; ?>'">
                <div class="flex justify-between items-center">
                    <div>
                        <span class="font-semibold"><?php echo __('Invoice - '); ?><?php echo date('d-m-Y', strtotime($date)); ?></span>
                        <span class="ml-4 text-gray-600"><?php echo __('Total Items: '); ?><?php echo $totalQty; ?> | <?php echo __('Total Amount: '); ?>$<?php echo number_format($totalAmount, 2); ?></span>
                    </div>
                    <div>
                        <a href="?action=invoice_detail&date=<?php echo $date; ?>" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600" onclick="event.stopPropagation();" title="<?php echo __('View Details'); ?>"><i class="fa-solid fa-caret-down"></i></a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>