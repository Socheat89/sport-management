<?php include __DIR__ . '/header.php'; ?>

<div class="flex items-center justify-between mb-8">
    <div>
        <h1 class="text-4xl font-bold text-gray-900"><?php echo __('Sport Management Dashboard'); ?></h1>
        <p class="text-lg text-gray-600 mt-2"><?php echo __('Overview of system status and quick actions'); ?></p>
    </div>
    <div class="flex items-center gap-4">
        <a href="?action=inventory" class="bg-gradient-to-r from-blue-500 to-blue-600 text-white px-6 py-3 rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('New Sale'); ?></a>
        <a href="?action=inventory" class="bg-white text-gray-800 px-6 py-3 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('Manage Inventory'); ?></a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-blue-100 text-sm font-medium"><?php echo __('Products'); ?></p>
                <p class="text-3xl font-bold"><?php echo intval($productCount ?? 0); ?></p>
            </div>
            <div class="bg-white bg-opacity-20 rounded-full p-4">
                <i class="fas fa-boxes text-2xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-gradient-to-r from-green-500 to-green-600 p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-green-100 text-sm font-medium"><?php echo __('Events'); ?></p>
                <p class="text-3xl font-bold"><?php echo intval($eventCount ?? 0); ?></p>
            </div>
            <div class="bg-white bg-opacity-20 rounded-full p-4">
                <i class="fas fa-calendar text-2xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-gradient-to-r from-yellow-500 to-orange-500 p-6 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300 text-white">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-yellow-100 text-sm font-medium"><?php echo __('Today\'s Sales'); ?></p>
                <p class="text-3xl font-bold">៛ <?php echo number_format( round(($todaySales ?? 0) * (float)($_SESSION['exchange_rate'] ?? 4000) / 100) * 100 , 0); ?></p>
            </div>
            <div class="bg-white bg-opacity-20 rounded-full p-4">
                <i class="fas fa-cash-register text-2xl"></i>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 bg-white p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
        <h2 class="text-xl font-bold mb-6 text-gray-800"><?php echo __('Recent Activity'); ?></h2>
        <?php if (!empty($recentActivity)): ?>
            <ul class="space-y-4">
                <?php foreach ($recentActivity as $act): ?>
                    <li class="p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors duration-200">
                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($act['time'] ?? ''); ?></div>
                        <div class="text-sm text-gray-700"><?php echo htmlspecialchars($act['message'] ?? ''); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-gray-500 italic"><?php echo __('No recent activity.'); ?></p>
        <?php endif; ?>
    </div>
    <div class="bg-white p-8 rounded-xl shadow-lg hover:shadow-xl transition-shadow duration-300">
        <h2 class="text-xl font-bold mb-6 text-gray-800"><?php echo __('Quick Actions'); ?></h2>
        <div class="flex flex-col gap-4">
            <a href="?action=inventory" class="w-full text-left bg-gradient-to-r from-indigo-500 to-indigo-600 text-white px-6 py-3 rounded-lg hover:from-indigo-600 hover:to-indigo-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('View Inventory'); ?></a>
            <a href="?action=schedule" class="w-full text-left bg-gradient-to-r from-gray-500 to-gray-600 text-white px-6 py-3 rounded-lg hover:from-gray-600 hover:to-gray-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('Manage Schedules'); ?></a>
            <a href="?action=pos" class="w-full text-left bg-gradient-to-r from-emerald-500 to-emerald-600 text-white px-6 py-3 rounded-lg hover:from-emerald-600 hover:to-emerald-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg"><?php echo __('Open POS'); ?></a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>