<?php
/**
 * Admin Panel: Dining Tables CRUD & QR Code Generator
 */
require_once __DIR__ . '/../includes/admin_header.php';

$success_msg = '';
$error_msg = '';

$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// --- HANDLE POST SUBMISSIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_table'])) {
        $table_number = trim(sanitize($_POST['table_number']));
        
        if (empty($table_number)) {
            $error_msg = 'Nomor meja tidak boleh kosong!';
        } else {
            try {
                // Check uniqueness
                $check = $pdo->prepare("SELECT COUNT(*) FROM dining_tables WHERE table_number = ?");
                $check->execute([$table_number]);
                if ($check->fetchColumn() > 0) {
                    $error_msg = "Nomor meja '{$table_number}' sudah ada!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO dining_tables (table_number, status) VALUES (?, 'empty')");
                    $stmt->execute([$table_number]);
                    $success_msg = "Meja nomor '{$table_number}' berhasil ditambahkan!";
                    header("Refresh: 1; URL=tables.php");
                }
            } catch (PDOException $e) {
                $error_msg = 'Gagal menambahkan meja: ' . $e->getMessage();
            }
        }
    }

    if (isset($_POST['edit_table']) && $id > 0) {
        $table_number = trim(sanitize($_POST['table_number']));
        
        if (empty($table_number)) {
            $error_msg = 'Nomor meja tidak boleh kosong!';
        } else {
            try {
                // Check uniqueness for other tables
                $check = $pdo->prepare("SELECT COUNT(*) FROM dining_tables WHERE table_number = ? AND id != ?");
                $check->execute([$table_number, $id]);
                if ($check->fetchColumn() > 0) {
                    $error_msg = "Nomor meja '{$table_number}' sudah digunakan oleh meja lain!";
                } else {
                    $stmt = $pdo->prepare("UPDATE dining_tables SET table_number = ? WHERE id = ?");
                    $stmt->execute([$table_number, $id]);
                    $success_msg = "Nomor meja berhasil diperbarui!";
                    header("Refresh: 1; URL=tables.php");
                }
            } catch (PDOException $e) {
                $error_msg = 'Gagal memperbarui meja: ' . $e->getMessage();
            }
        }
    }
}

// --- HANDLE DELETE ACTION ---
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM dining_tables WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = "Meja berhasil dihapus dari sistem.";
        header("Refresh: 1; URL=tables.php");
    } catch (PDOException $e) {
        $error_msg = 'Gagal menghapus meja: ' . $e->getMessage();
    }
}

// --- FETCH ALL DINING TABLES ---
try {
    $stmt = $pdo->query("SELECT * FROM dining_tables ORDER BY CAST(table_number AS UNSIGNED) ASC, table_number ASC");
    $tables = $stmt->fetchAll();
} catch (PDOException $e) {
    $tables = [];
    $error_msg = 'Gagal memuat meja: ' . $e->getMessage();
}

// --- FETCH DETAILS FOR EDIT ---
$edit_table = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM dining_tables WHERE id = ?");
    $stmt->execute([$id]);
    $edit_table = $stmt->fetch();
}
?>

<!-- Alert Panel -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<!-- CRUD Control Area -->
<div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem; align-items: start; margin-bottom: 2rem;">
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" class="print-hide-layout">
        <!-- Tables Manager List -->
        <div class="crud-panel" style="margin-bottom: 0;">
            <div class="crud-header">
                <h2 class="crud-title">📋 Pengelolaan Meja Makan</h2>
            </div>
            
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nomor Meja</th>
                            <th>Status Kunjungan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tables)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">Belum ada meja yang terdaftar.</td>
                            </tr>
                        <?php else: $no = 1; foreach ($tables as $t): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong>Meja <?= htmlspecialchars($t['table_number']) ?></strong></td>
                                <td>
                                    <?php if ($t['status'] === 'occupied'): ?>
                                        <span class="payment-badge pending">Diduduki</span>
                                    <?php else: ?>
                                        <span class="payment-badge success">Kosong</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="tables.php?action=edit&id=<?= $t['id'] ?>" class="btn-admin btn-admin-edit">✏️ Edit</a>
                                    <a href="tables.php?action=delete&id=<?= $t['id'] ?>" class="btn-admin btn-admin-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus meja ini? Seluruh pesanan historis terkait meja ini akan kehilangan referensi nomor meja.')">🗑️ Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add / Edit Form -->
        <div class="crud-panel" style="margin-bottom: 0;">
            <?php if ($edit_table): ?>
                <div class="crud-header">
                    <h2 class="crud-title">✏️ Edit Nomor Meja</h2>
                </div>
                <form method="POST" action="" class="admin-form">
                    <div class="admin-form-group">
                        <label for="table_number">Nomor Meja</label>
                        <input type="text" id="table_number" name="table_number" value="<?= htmlspecialchars($edit_table['table_number']) ?>" required autocomplete="off" autofocus>
                    </div>
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button type="submit" name="edit_table" class="btn-admin btn-admin-primary" style="flex-grow: 1; justify-content: center;">Simpan</button>
                        <a href="tables.php" class="btn-admin btn-admin-secondary">Batal</a>
                    </div>
                </form>
            <?php else: ?>
                <div class="crud-header">
                    <h2 class="crud-title">➕ Tambah Meja Baru</h2>
                </div>
                <form method="POST" action="" class="admin-form">
                    <div class="admin-form-group">
                        <label for="table_number">Nomor / Label Meja</label>
                        <input type="text" id="table_number" name="table_number" required placeholder="Contoh: 6, 7A, VIP-1..." autocomplete="off">
                    </div>
                    <button type="submit" name="add_table" class="btn-admin btn-admin-primary" style="width: 100%; justify-content: center; margin-top: 1rem;">
                        Simpan Nomor Meja
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- QR Generator Section -->
<div class="crud-panel print-area">
    <div class="crud-header">
        <h2 class="crud-title">🖨️ Generator QR Code Meja (Print Layout)</h2>
        <button id="print-qrcodes-btn" class="btn-admin btn-admin-primary print-hide-layout">🖨️ Cetak Semua QR Code Meja</button>
    </div>
    
    <p class="print-hide-layout" style="font-size: 0.85rem; color: var(--admin-text-secondary); margin-bottom: 1.5rem;">
        Di bawah ini adalah QR code untuk setiap meja. Tombol "Cetak" akan membuka jendela cetak browser Anda dengan format label cetak khusus. Pelanggan dapat memindai QR code ini menggunakan HP untuk membuka menu digital meja masing-masing secara otomatis.
    </p>

    <div class="qr-grid">
        <?php foreach ($tables as $t): ?>
            <div class="qr-card">
                <div class="qr-table-label">MEJA <?= htmlspecialchars($t['table_number']) ?></div>
                <div class="qr-container">
                    <!-- Target for qrcode.min.js rendering -->
                    <div class="qr-render-area" data-table="<?= htmlspecialchars($t['table_number']) ?>"></div>
                </div>
                <div style="font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.7;">
                    SCAN UNTUK MEMESAN<br>
                    <strong>KEDAI SEUHAH</strong>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Include local QRCode generator library downloaded earlier -->
<script src="../assets/js/qrcode.min.js"></script>

<!-- Add printable helper styles -->
<style>
@media print {
    .print-hide-layout {
        display: none !important;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
