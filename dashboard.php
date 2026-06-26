<?php
/**
 * Admin Dashboard Page
 * Displays statistics cards and real-time orders board
 */
require_once __DIR__ . '/../includes/admin_header.php';

// Fetch initial stats
$today = date('Y-m-d');
$month = date('Y-m');

try {
    // 1. Today's Revenue (Selesai status orders OR Success status payments)
    $stmt = $pdo->prepare("SELECT SUM(o.total_price) as today_rev 
                           FROM orders o 
                           LEFT JOIN payments p ON o.id = p.order_id
                           WHERE DATE(o.created_at) = ? AND (o.status = 'Selesai' OR p.status = 'Success')");
    $stmt->execute([$today]);
    $today_rev = $stmt->fetch()['today_rev'] ?: 0;

    // 2. Month's Revenue
    $stmt = $pdo->prepare("SELECT SUM(o.total_price) as month_rev 
                           FROM orders o 
                           LEFT JOIN payments p ON o.id = p.order_id
                           WHERE DATE_FORMAT(o.created_at, '%Y-%m') = ? AND (o.status = 'Selesai' OR p.status = 'Success')");
    $stmt->execute([$month]);
    $month_rev = $stmt->fetch()['month_rev'] ?: 0;

    // 3. Active Orders Count (Waiting, Processing, Ready)
    $stmt = $pdo->query("SELECT COUNT(*) as active_count FROM orders WHERE status != 'Selesai'");
    $active_orders = $stmt->fetch()['active_count'] ?: 0;

    // 4. Occupied Tables Count
    $stmt = $pdo->query("SELECT COUNT(*) as occupied_count FROM dining_tables WHERE status = 'occupied'");
    $occupied_tables = $stmt->fetch()['occupied_count'] ?: 0;

} catch (PDOException $e) {
    $today_rev = $month_rev = $active_orders = $occupied_tables = 0;
}
?>

<!-- Statistics Overview -->
<div class="stats-grid">
    <!-- Stat Card 1 -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Omset Hari Ini</h3>
            <div class="stat-number" id="stat-today-revenue"><?= format_rupiah($today_rev) ?></div>
        </div>
        <div class="stat-icon red">💵</div>
    </div>
    
    <!-- Stat Card 2 -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Omset Bulan Ini</h3>
            <div class="stat-number" id="stat-month-revenue"><?= format_rupiah($month_rev) ?></div>
        </div>
        <div class="stat-icon blue">📈</div>
    </div>
    
    <!-- Stat Card 3 -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Pesanan Aktif</h3>
            <div class="stat-number" id="stat-active-orders"><?= $active_orders ?></div>
        </div>
        <div class="stat-icon yellow">⏳</div>
    </div>
    
    <!-- Stat Card 4 -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Meja Terisi</h3>
            <div class="stat-number" id="stat-occupied-tables"><?= $occupied_tables ?></div>
        </div>
        <div class="stat-icon green">📍</div>
    </div>
</div>

<!-- Real-Time Orders Kanban Board Header -->
<div class="crud-header" style="margin-bottom: 1rem;">
    <h2 class="crud-title" style="display: flex; align-items: center; gap: 0.5rem;">
        <span>🔥</span> Antrean Pesanan Masuk (Realtime)
    </h2>
    <div style="display: flex; align-items: center; gap: 10px; font-size: 0.85rem; color: var(--admin-text-secondary);">
        <span class="pulse-indicator" style="width: 8px; height: 8px; background-color: var(--accent-green); border-radius: 50%; display: inline-block; animation: pulse-green 1.5s infinite;"></span>
        <span>Monitoring Aktif</span>
    </div>
</div>

<style>
@keyframes pulse-green {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}
</style>

<!-- Kanban Board Container -->
<div class="kanban-board">
    
    <!-- Column 1: Menunggu -->
    <div class="kanban-column" id="col-menunggu">
        <div class="column-header">
            <span class="column-title" style="color: var(--admin-primary);">📥 Menunggu</span>
            <span class="column-count" id="count-menunggu">0</span>
        </div>
        <div class="column-orders" id="orders-menunggu">
            <!-- Dynamic Injection -->
        </div>
    </div>
    
    <!-- Column 2: Diproses -->
    <div class="kanban-column" id="col-diproses">
        <div class="column-header">
            <span class="column-title" style="color: var(--accent-blue);">🍳 Diproses</span>
            <span class="column-count" id="count-diproses">0</span>
        </div>
        <div class="column-orders" id="orders-diproses">
            <!-- Dynamic Injection -->
        </div>
    </div>
    
    <!-- Column 3: Siap Diambil -->
    <div class="kanban-column" id="col-siap">
        <div class="column-header">
            <span class="column-title" style="color: var(--accent-green);">🔔 Siap Diambil</span>
            <span class="column-count" id="count-siap">0</span>
        </div>
        <div class="column-orders" id="orders-siap">
            <!-- Dynamic Injection -->
        </div>
    </div>
    
    <!-- Column 4: Selesai -->
    <div class="kanban-column" id="col-selesai">
        <div class="column-header">
            <span class="column-title" style="color: var(--admin-text-secondary);">✅ Selesai (Hari Ini)</span>
            <span class="column-count" id="count-selesai">0</span>
        </div>
        <div class="column-orders" id="orders-selesai">
            <!-- Dynamic Injection (last 5 items) -->
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
