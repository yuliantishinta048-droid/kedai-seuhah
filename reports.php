<?php
/**
 * Admin Panel: Transaction History & Sales Statistics
 */
require_once __DIR__ . '/../includes/admin_header.php';

$error_msg = '';

// --- FILTER PARAMS ---
$search = isset($_GET['search']) ? trim(sanitize($_GET['search'])) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$payment_filter = isset($_GET['payment']) ? sanitize($_GET['payment']) : '';
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : '';

// --- 1. COMPUTE CHARTS DATA IN PHP ---
// Daily Sales (Last 7 Days)
$daily_sales = [];
for ($i = 6; $i >= 0; $i--) {
    $date_str = date('Y-m-d', strtotime("-$i days"));
    $daily_sales[$date_str] = 0;
}

try {
    $daily_stmt = $pdo->query("SELECT DATE(o.created_at) as sales_date, SUM(o.total_price) as total 
                               FROM orders o 
                               LEFT JOIN payments p ON o.id = p.order_id 
                               WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                                 AND (o.status = 'Selesai' OR p.status = 'Success')
                               GROUP BY DATE(o.created_at)");
    while ($row = $daily_stmt->fetch()) {
        if (isset($daily_sales[$row['sales_date']])) {
            $daily_sales[$row['sales_date']] = floatval($row['total']);
        }
    }
} catch (PDOException $e) {
    $error_msg = 'Gagal memuat statistik harian: ' . $e->getMessage();
}

// Monthly Sales (Last 6 Months)
$monthly_sales = [];
for ($i = 5; $i >= 0; $i--) {
    $month_str = date('Y-m', strtotime("-$i months"));
    $monthly_sales[$month_str] = 0;
}

try {
    $monthly_stmt = $pdo->query("SELECT DATE_FORMAT(o.created_at, '%Y-%m') as sales_month, SUM(o.total_price) as total 
                                 FROM orders o 
                                 LEFT JOIN payments p ON o.id = p.order_id 
                                 WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                                   AND (o.status = 'Selesai' OR p.status = 'Success')
                                 GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')");
    while ($row = $monthly_stmt->fetch()) {
        if (isset($monthly_sales[$row['sales_month']])) {
            $monthly_sales[$row['sales_month']] = floatval($row['total']);
        }
    }
} catch (PDOException $e) {
    $error_msg = 'Gagal memuat statistik bulanan: ' . $e->getMessage();
}

// Determine maximum values for charting scales
$max_daily = !empty($daily_sales) ? max($daily_sales) : 0;
$max_daily = $max_daily > 0 ? $max_daily : 1; // avoid divide by zero

$max_monthly = !empty($monthly_sales) ? max($monthly_sales) : 0;
$max_monthly = $max_monthly > 0 ? $max_monthly : 1; // avoid divide by zero


// --- 2. BUILD TRANSACTION LOGS FILTERED QUERY ---
$where_clauses = ["1=1"];
$params = [];

if (!empty($search)) {
    $where_clauses[] = "(o.order_number LIKE ? OR o.customer_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $where_clauses[] = "o.status = ?";
    $params[] = $status_filter;
}

if (!empty($payment_filter)) {
    $where_clauses[] = "p.status = ?";
    $params[] = $payment_filter;
}

if (!empty($start_date)) {
    $where_clauses[] = "DATE(o.created_at) >= ?";
    $params[] = $start_date;
}

if (!empty($end_date)) {
    $where_clauses[] = "DATE(o.created_at) <= ?";
    $params[] = $end_date;
}

$where_sql = implode(" AND ", $where_clauses);

try {
    $query_sql = "SELECT o.*, t.table_number, p.method as payment_method, p.status as payment_status 
                  FROM orders o 
                  LEFT JOIN dining_tables t ON o.table_id = t.id 
                  LEFT JOIN payments p ON o.id = p.order_id 
                  WHERE $where_sql 
                  ORDER BY o.created_at DESC";
                  
    $stmt = $pdo->prepare($query_sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
    $error_msg = 'Gagal memuat riwayat transaksi: ' . $e->getMessage();
}
?>

<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<!-- ==========================================
     STATISTICS & GRAPHS SECTION
     ========================================== -->
<div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem; margin-bottom: 2.5rem;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        
        <!-- Daily sales graph -->
        <div class="chart-container" style="margin-top:0;">
            <h3 class="crud-title">📆 Penjualan Harian (7 Hari Terakhir)</h3>
            <p style="font-size:0.75rem; color:var(--admin-text-secondary);">Hanya menghitung pesanan berstatus Selesai / Terbayar</p>
            
            <div class="chart-bar-list">
                <?php foreach ($daily_sales as $date => $total): 
                    $pct = ($total / $max_daily) * 100;
                    $formatted_date = date('d M Y', strtotime($date));
                ?>
                    <div class="chart-bar-row">
                        <span class="chart-bar-label"><?= $formatted_date ?></span>
                        <div class="chart-bar-track">
                            <div class="chart-bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span class="chart-bar-value"><?= format_rupiah($total) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Monthly sales graph -->
        <div class="chart-container" style="margin-top:0;">
            <h3 class="crud-title">📅 Penjualan Bulanan (6 Bulan Terakhir)</h3>
            <p style="font-size:0.75rem; color:var(--admin-text-secondary);">Hanya menghitung pesanan berstatus Selesai / Terbayar</p>
            
            <div class="chart-bar-list">
                <?php foreach ($monthly_sales as $month_key => $total): 
                    $pct = ($total / $max_monthly) * 100;
                    $formatted_month = date('F Y', strtotime($month_key . "-01"));
                ?>
                    <div class="chart-bar-row">
                        <span class="chart-bar-label"><?= $formatted_month ?></span>
                        <div class="chart-bar-track">
                            <div class="chart-bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span class="chart-bar-value"><?= format_rupiah($total) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
    </div>
</div>

<!-- ==========================================
     TRANSACTIONS LISTING AND FILTERING
     ========================================== -->
<div class="crud-panel">
    <div class="crud-header">
        <h2 class="crud-title">📜 Riwayat Transaksi Penjualan</h2>
    </div>
    
    <!-- Filter Form -->
    <form method="GET" action="" class="admin-form" style="margin-bottom: 2rem; background-color: var(--bg-admin-surface); padding: 1.25rem; border-radius: 8px; border: 1px solid var(--admin-border);">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem;">
            
            <div class="admin-form-group">
                <label for="search">Cari Pesanan</label>
                <input type="text" id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="No Pesanan / Nama...">
            </div>
            
            <div class="admin-form-group">
                <label for="status">Status Pesanan</label>
                <select id="status" name="status">
                    <option value="">-- Semua Status --</option>
                    <option value="Menunggu" <?= $status_filter === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="Diproses" <?= $status_filter === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="Siap Diambil" <?= $status_filter === 'Siap Diambil' ? 'selected' : '' ?>>Siap Diambil</option>
                    <option value="Selesai" <?= $status_filter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>

            <div class="admin-form-group">
                <label for="payment">Status Bayar</label>
                <select id="payment" name="payment">
                    <option value="">-- Semua Pembayaran --</option>
                    <option value="Pending" <?= $payment_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Success" <?= $payment_filter === 'Success' ? 'selected' : '' ?>>Success</option>
                    <option value="Failed" <?= $payment_filter === 'Failed' ? 'selected' : '' ?>>Failed</option>
                </select>
            </div>
            
            <div class="admin-form-group">
                <label for="start_date">Mulai Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
            </div>
            
            <div class="admin-form-group">
                <label for="end_date">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
            </div>
            
        </div>
        
        <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem;">
            <a href="reports.php" class="btn-admin btn-admin-secondary">Reset Filter</a>
            <button type="submit" class="btn-admin btn-admin-primary">🔍 Terapkan Filter</button>
        </div>
    </form>
    
    <!-- Logs Table -->
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No Pesanan</th>
                    <th>Tanggal/Waktu</th>
                    <th>Nama Pelanggan</th>
                    <th>Meja</th>
                    <th>Total</th>
                    <th>Status Pesanan</th>
                    <th>Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Tidak ada data transaksi yang cocok dengan filter.</td>
                    </tr>
                <?php else: foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <strong style="color: var(--admin-primary); font-family: 'Outfit';">
                                #<?= htmlspecialchars($o['order_number']) ?>
                            </strong>
                        </td>
                        <td><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
                        <td>
                            <strong><?= htmlspecialchars($o['customer_name']) ?></strong>
                            <?php if(!empty($o['notes'])): ?>
                                <br><small style="color: var(--admin-text-secondary); font-style: italic;">"<?= htmlspecialchars($o['notes']) ?>"</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="background-color: var(--bg-admin-surface); padding: 2px 6px; border-radius: 4px; font-size: 0.8rem; font-weight: 700;">
                                Meja <?= htmlspecialchars($o['table_number'] ?: '-') ?>
                            </span>
                        </td>
                        <td style="font-weight: 700; color: var(--admin-text); font-family: 'Outfit';">
                            <?= format_rupiah($o['total_price']) ?>
                        </td>
                        <td>
                            <?php 
                                $s_badge = 'completed';
                                if ($o['status'] === 'Menunggu') $s_badge = 'waiting';
                                if ($o['status'] === 'Diproses') $s_badge = 'processing';
                                if ($o['status'] === 'Siap Diambil') $s_badge = 'ready';
                            ?>
                            <span class="payment-badge <?= $s_badge ?>"><?= htmlspecialchars($o['status']) ?></span>
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 2px;">
                                <span style="font-size: 0.75rem; color: var(--admin-text-secondary); font-weight: 600; text-align: center;">
                                    <?= htmlspecialchars($o['payment_method']) ?>
                                </span>
                                <span class="payment-badge <?= strtolower($o['payment_status']) ?>" style="text-align: center;">
                                    <?= htmlspecialchars($o['payment_status']) ?>
                                </span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
