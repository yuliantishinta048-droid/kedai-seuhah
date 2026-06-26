<?php
/**
 * Customer Order Status Page for Kedai Seuhah
 * Tracks the preparation process of a placed order in real-time.
 */
require_once __DIR__ . '/includes/header.php';

// Check order parameter
$order_number = isset($_GET['order']) ? sanitize($_GET['order']) : '';

if (empty($order_number)) {
    echo '
    <div class="status-container" style="max-width: 500px; margin: 4rem auto;">
        <div class="status-icon" style="background-color: rgba(239, 68, 68, 0.1); color: #ef4444;">❌</div>
        <h2 class="status-title">Pesanan Tidak Ditemukan</h2>
        <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Parameter nomor pesanan kosong atau tidak valid.</p>
        <a href="index.php" class="btn btn-primary">Kembali ke Menu Utama</a>
    </div>
    ';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

try {
    // Fetch order details
    $order_stmt = $pdo->prepare("SELECT o.*, t.table_number, p.method as payment_method, p.status as payment_status 
                                 FROM orders o 
                                 LEFT JOIN dining_tables t ON o.table_id = t.id 
                                 LEFT JOIN payments p ON o.id = p.order_id 
                                 WHERE o.order_number = ?");
    $order_stmt->execute([$order_number]);
    $order = $order_stmt->fetch();
    
    if (!$order) {
        echo '
        <div class="status-container" style="max-width: 500px; margin: 4rem auto;">
            <div class="status-icon" style="background-color: rgba(239, 68, 68, 0.1); color: #ef4444;">❌</div>
            <h2 class="status-title">Pesanan Tidak Ditemukan</h2>
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Pesanan dengan nomor <strong>' . htmlspecialchars($order_number) . '</strong> tidak terdaftar di sistem kami.</p>
            <a href="index.php" class="btn btn-primary">Kembali ke Menu Utama</a>
        </div>
        ';
        require_once __DIR__ . '/includes/footer.php';
        exit;
    }
    
    // Fetch ordered items
    $items_stmt = $pdo->prepare("SELECT oi.*, m.name as menu_name 
                                 FROM order_items oi 
                                 LEFT JOIN menus m ON oi.menu_id = m.id 
                                 WHERE oi.order_id = ?");
    $items_stmt->execute([$order['id']]);
    $order_items = $items_stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Kesalahan sistem: " . $e->getMessage());
}

// Map status to CSS classes and descriptions
$status = $order['status'];
$status_class = '';
$status_desc = '';
$icon_content = '⏳';
$icon_class = '';

if ($status === 'Menunggu') {
    $status_class = 'waiting';
    $status_desc = 'Pesanan Anda telah diterima dan sedang mengantri untuk diproses oleh koki.';
    $icon_content = '⏳';
} elseif ($status === 'Diproses') {
    $status_class = 'processing';
    $status_desc = 'Pesanan Anda sedang dimasak dengan penuh cinta dan rasa pedas yang menggila!';
    $icon_content = '🍳';
    $icon_class = 'processed';
} elseif ($status === 'Siap Diambil') {
    $status_class = 'ready';
    $status_desc = 'Pesanan Anda sudah SIAP! Silakan ambil di konter penyerahan makanan.';
    $icon_content = '🔔';
    $icon_class = 'ready';
} elseif ($status === 'Selesai') {
    $status_class = 'completed';
    $status_desc = 'Terima kasih telah memesan di Kedai Seuhah! Selamat menikmati hidangan Anda.';
    $icon_content = '😋';
    $icon_class = 'completed';
}
?>

<div class="status-container">
    <div id="status-icon" class="status-icon <?= $icon_class ?>">
        <?= $icon_content ?>
    </div>
    
    <span class="status-number">Pesanan Anda #<?= htmlspecialchars($order['order_number']) ?></span>
    <h1 id="status-title" class="status-title">Status: <span id="status-text" class="status-badge <?= $status_class ?>"><?= htmlspecialchars($status) ?></span></h1>
    
    <p id="status-desc" style="color: var(--text-secondary); margin-bottom: 2rem; line-height: 1.6; font-size: 1.05rem;">
        <?= htmlspecialchars($status_desc) ?>
    </p>

    <!-- Order Summary Details -->
    <div class="order-meta-info">
        <div class="order-meta-row">
            <span>Nama Pelanggan:</span>
            <strong><?= htmlspecialchars($order['customer_name']) ?></strong>
        </div>
        <div class="order-meta-row">
            <span>Nomor Meja:</span>
            <strong>Meja <?= htmlspecialchars($order['table_number'] ?: '-') ?></strong>
        </div>
        <div class="order-meta-row">
            <span>Metode Pembayaran:</span>
            <strong><?= htmlspecialchars($order['payment_method']) ?> (<?= htmlspecialchars($order['payment_status']) ?>)</strong>
        </div>
        <?php if (!empty($order['notes'])): ?>
            <div class="order-meta-row" style="flex-direction: column; align-items: flex-start; gap: 4px;">
                <span>Catatan Pesanan:</span>
                <em style="color: var(--text-secondary); font-size: 0.85rem;">"<?= htmlspecialchars($order['notes']) ?>"</em>
            </div>
        <?php endif; ?>
        <div class="order-meta-row">
            <span>Total Pembayaran:</span>
            <span style="color: var(--primary); font-weight: 800; font-family: var(--font-heading); font-size: 1.1rem;"><?= format_rupiah($order['total_price']) ?></span>
        </div>
    </div>

    <!-- Items Ordered Breakdown -->
    <div class="order-items-summary">
        <h3>Rincian Menu</h3>
        <?php foreach ($order_items as $item): ?>
            <div class="summary-item-row">
                <span>
                    <strong><?= $item['quantity'] ?>x</strong> <?= htmlspecialchars($item['menu_name'] ?: 'Menu Terhapus') ?>
                    <?php if (!empty($item['notes'])): ?>
                        <br><small style="color: var(--text-secondary); font-style: italic; margin-left: 15px;">Catatan: <?= htmlspecialchars($item['notes']) ?></small>
                    <?php endif; ?>
                </span>
                <span><?= format_rupiah($item['price'] * $item['quantity']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div style="display: flex; gap: 1rem; justify-content: center;">
        <a href="index.php<?= $order['table_number'] ? '?table=' . $order['table_number'] : '' ?>" class="btn btn-secondary">Pesan Menu Lagi</a>
    </div>
</div>

<!-- Real-time Status Polling JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const orderNumber = '<?= $order_number ?>';
    let currentStatus = '<?= $status ?>';
    
    // Elements to update
    const statusIcon = document.getElementById('status-icon');
    const statusText = document.getElementById('status-text');
    const statusDesc = document.getElementById('status-desc');
    
    const pollStatus = () => {
        fetch(`api/get_order_status.php?order=${orderNumber}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.status !== currentStatus) {
                    currentStatus = data.status;
                    
                    // Update Text status
                    statusText.textContent = currentStatus;
                    statusText.className = 'status-badge'; // reset class
                    
                    // Remove all icon classes
                    statusIcon.className = 'status-icon';
                    
                    // Set class, icon and descriptions
                    if (currentStatus === 'Menunggu') {
                        statusText.classList.add('waiting');
                        statusIcon.innerHTML = '⏳';
                        statusDesc.textContent = 'Pesanan Anda telah diterima dan sedang mengantri untuk diproses oleh koki.';
                    } else if (currentStatus === 'Diproses') {
                        statusText.classList.add('processing');
                        statusIcon.classList.add('processed');
                        statusIcon.innerHTML = '🍳';
                        statusDesc.textContent = 'Pesanan Anda sedang dimasak dengan penuh cinta dan rasa pedas yang menggila!';
                    } else if (currentStatus === 'Siap Diambil') {
                        statusText.classList.add('ready');
                        statusIcon.classList.add('ready');
                        statusIcon.innerHTML = '🔔';
                        statusDesc.textContent = 'Pesanan Anda sudah SIAP! Silakan ambil di konter penyerahan makanan.';
                        if (window.showToast) showToast('Hore! Pesanan Anda sudah siap diambil!', 'success');
                    } else if (currentStatus === 'Selesai') {
                        statusText.classList.add('completed');
                        statusIcon.classList.add('completed');
                        statusIcon.innerHTML = '😋';
                        statusDesc.textContent = 'Terima kasih telah memesan di Kedai Seuhah! Selamat menikmati hidangan Anda.';
                    }
                }
            })
            .catch(err => console.error('Status check polling error:', err));
    };
    
    // Poll every 5 seconds
    const intervalId = setInterval(() => {
        if (currentStatus === 'Selesai') {
            clearInterval(intervalId); // Stop polling if order completed
            return;
        }
        pollStatus();
    }, 5000);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
