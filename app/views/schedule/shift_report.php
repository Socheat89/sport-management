<?php include __DIR__ . '/../header.php'; ?>

<style>
/* Modern Premium Design System */
:root {
    --primary: #6366f1;
    --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
    --bg-main: #f8fafc;
    --card-bg: rgba(255, 255, 255, 0.9);
    --glass-border: rgba(255, 255, 255, 0.4);
    --radius-xl: 1.5rem;
    --shadow-premium: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.glass-card {
    background: var(--card-bg);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid var(--glass-border);
    box-shadow: var(--shadow-premium);
    border-radius: var(--radius-xl);
    transition: all 0.3s ease;
}

.report-header {
    background: var(--primary-gradient);
    padding: 3rem 2rem;
    border-radius: var(--radius-xl);
    margin-bottom: 2.5rem;
    color: white;
    position: relative;
    overflow: hidden;
}

.report-header::after {
    content: '';
    position: absolute;
    right: -10%;
    top: -20%;
    width: 300px;
    height: 300px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    filter: blur(50px);
}

.form-input-premium {
    background: #f1f5f9;
    border: 2px solid transparent;
    border-radius: 1rem;
    padding: 0.75rem 1rem;
    transition: all 0.2s ease;
    width: 100%;
    font-weight: 500;
}

.form-input-premium:focus {
    background: white;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
    outline: none;
}

.btn-report {
    padding: 0.75rem 1.5rem;
    border-radius: 1rem;
    font-weight: 700;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.table-premium th {
    background: #f8fafc;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    font-weight: 800;
    color: #64748b;
    padding: 1.25rem 1rem;
}

.table-premium td {
    padding: 1.25rem 1rem;
    font-weight: 500;
    color: #334155;
}

.stat-value {
    background: linear-gradient(to right, #1e293b, #334155);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
</style>

<div class="report-header">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div>
            <h1 class="text-4xl font-black flex items-center gap-4">
                <i class="fas fa-chart-pie"></i>
                <?php echo __('Shift Report'); ?>
            </h1>
            <p class="text-indigo-100 mt-2 font-medium opacity-80"><?php echo __('Track and analyze performance across operational shifts'); ?></p>
        </div>
        
        <div class="glass-card p-4 bg-white/10 border-white/20">
            <form method="GET" action="" class="flex flex-col md:flex-row gap-3">
                <input type="hidden" name="action" value="shift_report">
                <div class="flex items-center gap-2">
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>" class="bg-white text-slate-900 border-none rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500/50 text-sm shadow-sm">
                    <span class="text-white font-black">→</span>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>" class="bg-white text-slate-900 border-none rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500/50 text-sm shadow-sm">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-indigo-600 text-white font-bold px-5 py-2 rounded-lg hover:bg-indigo-700 transition-all shadow-lg active:scale-95">
                        <i class="fas fa-filter"></i>
                    </button>
                    <a href="?action=shift_report" class="bg-white/20 text-white font-bold px-4 py-2 rounded-lg hover:bg-white/30 transition-all text-sm flex items-center">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$setting = new Setting();
$currency = $setting->getValue('table_booking_currency') ?? 'usd';
function formatCurrency($amount, $currency) {
    if ($currency === 'riel') {
        return '<span class="text-emerald-600 font-bold">៛' . number_format($amount, 0) . '</span>';
    } else {
        return '<span class="text-indigo-600 font-bold">$' . number_format($amount, 2) . '</span>';
    }
}
?>

<!-- Sales Summary -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
    <div class="glass-card p-8 group overflow-hidden border-none bg-gradient-to-br from-white to-indigo-50/50">
        <div class="flex items-center justify-between relative z-10">
            <div>
                <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-2"><?php echo __('Total Sales Value'); ?></p>
                <div class="text-5xl font-black stat-value">
                    <?php 
                    $total = array_sum(array_column($shiftTotals, 'total_sales'));
                    echo $currency === 'riel' ? '៛' . number_format($total, 0) : '$' . number_format($total, 2);
                    ?>
                </div>
            </div>
            <div class="w-16 h-16 bg-indigo-500/10 text-indigo-600 rounded-3xl flex items-center justify-center text-3xl group-hover:rotate-12 transition-transform">
                <i class="fas fa-coins"></i>
            </div>
        </div>
        <div class="absolute -right-4 -bottom-4 text-indigo-500/5 text-9xl font-black italic">SALES</div>
    </div>

    <div class="glass-card p-8 group overflow-hidden border-none bg-gradient-to-br from-white to-emerald-50/50">
        <div class="flex items-center justify-between relative z-10">
            <div>
                <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-2"><?php echo __('Total Shifts'); ?></p>
                <div class="text-5xl font-black stat-value"><?php echo count($shiftTotals); ?></div>
            </div>
            <div class="w-16 h-16 bg-emerald-500/10 text-emerald-600 rounded-3xl flex items-center justify-center text-3xl group-hover:rotate-12 transition-transform">
                <i class="fas fa-user-clock"></i>
            </div>
        </div>
        <div class="absolute -right-4 -bottom-4 text-emerald-500/5 text-9xl font-black italic">SHIFTS</div>
    </div>
</div>

<!-- Shift Sales Summary -->
<div class="glass-card overflow-hidden">
    <div class="p-8 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-2xl font-black text-slate-800 flex items-center gap-3">
            <i class="fas fa-list-ul text-indigo-500"></i>
            <?php echo __('Shift Sales Summary'); ?>
        </h2>
        <span class="px-4 py-1.5 bg-slate-50 text-slate-400 rounded-full font-bold text-xs uppercase tracking-widest">
            Tabular Data
        </span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full table-premium">
            <thead>
                <tr>
                    <th><?php echo __('Shift Name'); ?></th>
                    <th><i class="far fa-clock mr-2"></i><?php echo __('Time Range'); ?></th>
                    <th><?php echo __('Status'); ?></th>
                    <th><?php echo __('Total Sales'); ?></th>
                    <th><?php echo __('Transactions'); ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($shiftTotals as $shiftTotal): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="font-bold text-slate-800">
                            <?php echo htmlspecialchars($shiftTotal['shift']['name']); ?>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 bg-slate-100 rounded text-xs"><?php echo htmlspecialchars($shiftTotal['shift']['start_time']); ?></span>
                                <span class="text-slate-300">→</span>
                                <span class="px-2 py-0.5 bg-slate-100 rounded text-xs"><?php echo htmlspecialchars($shiftTotal['shift']['end_time']); ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?php echo $shiftTotal['shift']['is_active'] ? 'bg-emerald-100 text-emerald-600' : 'bg-slate-100 text-slate-400'; ?>">
                                <?php echo $shiftTotal['shift']['is_active'] ? __('Active') : __('Inactive'); ?>
                            </span>
                        </td>
                        <td class="text-lg">
                            <?php echo formatCurrency($shiftTotal['total_sales'], $currency); ?>
                        </td>
                        <td>
                            <span class="font-bold text-slate-500 px-3 py-1 bg-slate-50 rounded-lg">
                                <?php echo $shiftTotal['sales_count']; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
@media (max-width: 767px) {
    .report-header { padding: 2rem 1rem; border-radius: 1rem; }
    .report-header h1 { font-size: 2rem; }
    .table-premium th, .table-premium td { padding: 1rem 0.75rem; font-size: 0.8rem; }
}
</style>

<?php include __DIR__ . '/../footer.php'; ?>

<?php include __DIR__ . '/../footer.php'; ?>