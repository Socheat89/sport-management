<?php include __DIR__ . '/header.php'; ?>

<style>
/* Modern Premium Design System */
:root {
    --primary: #6366f1;
    --primary-hover: #4f46e5;
    --secondary: #94a3b8;
    --success: #10b981;
    --danger: #ef4444;
    --warning: #f59e0b;
    --bg-main: #f8fafc;
    --card-bg: rgba(255, 255, 255, 0.8);
    --glass-border: rgba(255, 255, 255, 0.4);
    --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    --shadow-lg: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
    --radius-lg: 1rem;
    --radius-xl: 1.5rem;
}

/* Glassmorphism Classes */
.glass-card {
    background: var(--card-bg);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid var(--glass-border);
    box-shadow: var(--shadow-lg);
    border-radius: var(--radius-lg);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.glass-card:hover {
    box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.15);
    transform: translateY(-4px);
}

/* Header Enhancement */
.dashboard-header {
    background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
    padding: 2.5rem 2rem;
    border-radius: var(--radius-xl);
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
    color: white;
}

.dashboard-header::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -10%;
    width: 300px;
    height: 300px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    filter: blur(40px);
}

.dashboard-header h1 {
    font-size: 2.5rem;
    font-weight: 800;
    letter-spacing: -0.025em;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Animated Stat Badges */
.stat-icon {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 1.25rem;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(8px);
    font-size: 1.5rem;
    transition: transform 0.3s ease;
}

.glass-card:hover .stat-icon {
    transform: rotate(12deg) scale(1.1);
}

/* Activity Items */
.activity-item {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 1rem;
    padding: 1.25rem;
    transition: all 0.2s ease;
}

.activity-item:hover {
    background: white;
    border-color: var(--primary);
    box-shadow: var(--shadow);
    transform: translateX(4px);
}

.btn-premium {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1.5rem;
    border-radius: 1rem;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
}

.btn-premium-solid {
    background: white;
    color: var(--primary);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.btn-premium-solid:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.15);
}

.btn-sidebar-action {
    width: 100%;
    justify-content: center;
    padding: 1rem;
    border-radius: 1rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    transition: all 0.3s ease;
}
</style>

<div class="dashboard-header flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
    <div>
        <h1 class="flex items-center gap-4">
            <i class="fas fa-th-large animate-pulse"></i>
            <?php echo __('Sport Management Dashboard'); ?>
        </h1>
        <p class="text-indigo-100 mt-2 font-medium opacity-90 text-lg"><?php echo __('Overview of system status and quick actions'); ?></p>
    </div>
    <div class="flex items-center gap-4">
        <a href="?action=inventory" class="btn-premium btn-premium-solid">
            <i class="fas fa-shopping-cart"></i>
            <?php echo __('New Sale'); ?>
        </a>
        <a href="?action=inventory" class="btn-premium bg-white/20 hover:bg-white/30 text-white backdrop-blur-md border border-white/30">
            <i class="fas fa-warehouse"></i>
            <?php echo __('Manage Inventory'); ?>
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
    <div class="glass-card p-6 border-l-4 border-indigo-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-1"><?php echo __('Total Products'); ?></p>
                <p class="text-4xl font-extrabold text-slate-800"><?php echo intval($productCount ?? 0); ?></p>
            </div>
            <div class="stat-icon text-indigo-600 bg-indigo-50">
                <i class="fas fa-box-open"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center gap-2 text-xs font-bold text-emerald-500">
            <i class="fas fa-arrow-up"></i>
            <span>Active Inventory</span>
        </div>
    </div>

    <div class="glass-card p-6 border-l-4 border-emerald-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-1"><?php echo __('Total Events'); ?></p>
                <p class="text-4xl font-extrabold text-slate-800"><?php echo intval($eventCount ?? 0); ?></p>
            </div>
            <div class="stat-icon text-emerald-600 bg-emerald-50">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center gap-2 text-xs font-bold text-emerald-500">
            <i class="fas fa-check-circle"></i>
            <span>Confirmed Bookings</span>
        </div>
    </div>

    <div class="glass-card p-6 border-l-4 border-amber-500 bg-gradient-to-br from-white to-amber-50/30">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-slate-500 text-xs font-bold uppercase tracking-widest mb-1"><?php echo __('Today\'s Sales'); ?></p>
                <p class="text-3xl font-extrabold text-slate-800">
                    <span class="text-amber-600">៛</span> <?php echo number_format( round(($todaySales ?? 0) * (float)($_SESSION['exchange_rate'] ?? 4000) / 100) * 100 , 0); ?>
                </p>
            </div>
            <div class="stat-icon text-amber-600 bg-amber-50">
                <i class="fas fa-wallet"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center gap-2 text-xs font-bold text-amber-600">
            <i class="fas fa-history"></i>
            <span>Real-time Revenue</span>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    <div class="lg:col-span-3 glass-card p-8">
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-2xl font-extrabold text-slate-800 flex items-center gap-3">
                <i class="fas fa-bolt text-amber-400"></i>
                <?php echo __('Recent Activity'); ?>
            </h2>
            <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Latest updates</span>
        </div>
        
        <?php if (!empty($recentActivity)): ?>
            <div class="space-y-4">
                <?php foreach ($recentActivity as $act): ?>
                    <div class="activity-item group">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex gap-4">
                                <div class="mt-1 w-2 h-2 rounded-full bg-indigo-500 group-hover:scale-150 transition-transform"></div>
                                <div>
                                    <p class="text-slate-700 font-semibold mb-1"><?php echo htmlspecialchars($act['message'] ?? ''); ?></p>
                                    <div class="flex items-center gap-2 text-xs text-slate-400 font-bold">
                                        <i class="far fa-clock"></i>
                                        <?php echo htmlspecialchars($act['time'] ?? ''); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity">
                                <i class="fas fa-chevron-right text-slate-300"></i>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12 bg-slate-50 rounded-2xl border border-dashed border-slate-300">
                <i class="fas fa-stream text-4xl text-slate-200 mb-4"></i>
                <p class="text-slate-400 font-medium"><?php echo __('No recent activity to show.'); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="lg:col-span-1 space-y-6">
        <div class="glass-card p-6 bg-white border-slate-200">
            <h2 class="text-sm font-bold mb-6 text-slate-900 uppercase tracking-widest flex items-center gap-2">
                <i class="fas fa-rocket text-indigo-600"></i>
                <?php echo __('Quick Actions'); ?>
            </h2>
            <div class="flex flex-col gap-3">
                <a href="?action=inventory" class="btn-sidebar-action flex items-center gap-3 bg-slate-50 hover:bg-slate-100 text-slate-900 border border-slate-200 shadow-sm">
                    <i class="fas fa-boxes text-indigo-500"></i>
                    <?php echo __('Inventory'); ?>
                </a>
                <a href="?action=schedule" class="btn-sidebar-action flex items-center gap-3 bg-slate-50 hover:bg-slate-100 text-slate-900 border border-slate-200 shadow-sm">
                    <i class="fas fa-calendar-alt text-indigo-500"></i>
                    <?php echo __('Schedules'); ?>
                </a>
                <a href="?action=pos" class="btn-sidebar-action flex items-center gap-3 bg-indigo-600 hover:bg-indigo-700 text-white border-none shadow-lg shadow-indigo-500/20">
                    <i class="fas fa-cash-register"></i>
                    <?php echo __('Open POS'); ?>
                </a>
            </div>
        </div>

        <!-- Mini Help Card -->
        <div class="glass-card p-6 border-none bg-indigo-50">
            <div class="w-10 h-10 bg-indigo-600 text-white rounded-xl flex items-center justify-center mb-4 shadow-lg">
                <i class="fas fa-lightbulb"></i>
            </div>
            <h4 class="font-bold text-indigo-900 mb-2">Pro Tip</h4>
            <p class="text-xs text-indigo-700 leading-relaxed opacity-80">
                Use the **POS** system for faster transactions and automatic inventory updates.
            </p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>