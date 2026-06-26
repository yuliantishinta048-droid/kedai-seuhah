<?php
/**
 * Admin Panel: QRIS Payment Image Settings Manager
 */
require_once __DIR__ . '/../includes/admin_header.php';

$success_msg = '';
$error_msg = '';

$upload_dir = __DIR__ . '/../uploads/qris/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qris'])) {
    if (isset($_FILES['qris_file']) && $_FILES['qris_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['qris_file']['tmp_name'];
        $file_name = $_FILES['qris_file']['name'];
        $file_size = $_FILES['qris_file']['size'];
        
        // Validate extension
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $allowed_exts)) {
            $error_msg = 'Format gambar tidak didukung! Gunakan JPG, JPEG, PNG, atau WEBP.';
        } elseif ($file_size > 3 * 1024 * 1024) { // 3MB Max
            $error_msg = 'Ukuran berkas gambar maksimal adalah 3MB!';
        } else {
            // Generate unique filename
            $new_filename = 'qris_' . time() . '_' . rand(10, 99) . '.' . $ext;
            
            if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                // Get old image filename from settings to delete it
                $old_qris_relative = get_setting('qris_image');
                
                // Update database setting
                $relative_path = 'uploads/qris/' . $new_filename;
                if (update_setting('qris_image', $relative_path)) {
                    $success_msg = 'QRIS Merchant berhasil diperbarui!';
                    
                    // Clean up old custom QRIS image from filesystem if it exists
                    if (!empty($old_qris_relative) && $old_qris_relative !== 'uploads/qris/qris-current.png') {
                        $old_file_path = __DIR__ . '/../' . $old_qris_relative;
                        if (file_exists($old_file_path)) {
                            unlink($old_file_path);
                        }
                    }
                } else {
                    $error_msg = 'Gagal menyimpan konfigurasi ke database.';
                }
            } else {
                $error_msg = 'Gagal memindahkan berkas yang diunggah ke server.';
            }
        }
    } else {
        $error_msg = 'Silakan pilih berkas gambar QRIS yang valid sebelum mengunggah!';
    }
}

// Fetch current QRIS settings path
$current_qris_relative = get_setting('qris_image') ?: 'uploads/qris/qris-current.png';
$qris_image_src = file_exists(__DIR__ . '/../' . $current_qris_relative) ? '../' . $current_qris_relative : '../assets/images/qris-default.png';
?>

<!-- Alert Panel -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<div class="crud-panel">
    <div class="crud-header">
        <h2 class="crud-title">🖼️ Pengaturan Gambar QRIS Merchant</h2>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr; gap: 2rem; align-items: start;">
        <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 2rem;">
            <!-- Current QRIS Display -->
            <div style="text-align: center; background-color: var(--bg-admin-surface); padding: 1.5rem; border-radius: var(--border-radius); border: 1px solid var(--admin-border);">
                <h3 style="font-size: 0.95rem; margin-bottom: 1rem; color: var(--admin-text-secondary);">Barcode Aktif Saat Ini</h3>
                <img src="<?= $qris_image_src ?>" alt="QRIS Merchant Active" style="max-width: 240px; width: 100%; border-radius: 8px; border: 4px solid #ffffff; box-shadow: var(--shadow-admin);">
            </div>
            
            <!-- Upload Panel -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div style="line-height: 1.6; font-size: 0.9rem; color: var(--admin-text-secondary);">
                    <p style="margin-bottom: 0.5rem;"><strong style="color: var(--admin-text)">Cara Kerja QRIS:</strong></p>
                    <ol style="margin-left: 1.25rem; display: flex; flex-direction: column; gap: 0.25rem;">
                        <li>Unduh template atau dapatkan barcode QRIS resmi dari penyedia merchant bank atau e-wallet (GoPay, OVO, ShopeePay, LinkAja, dll).</li>
                        <li>Unggah file gambar barcode tersebut di form samping ini.</li>
                        <li>Ketika pembeli memilih metode pembayaran "QRIS" di HP, sistem akan menampilkan barcode ini secara dinamis lengkap dengan nominal total belanja yang harus ditransfer.</li>
                    </ol>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" class="admin-form" style="background-color: var(--bg-admin-surface); padding: 1.5rem; border-radius: var(--border-radius); border: 1px dashed var(--admin-border);">
                    <div class="admin-form-group">
                        <label for="qris_file" style="font-weight: 700; color: var(--admin-text)">Pilih Gambar QRIS Baru</label>
                        <input type="file" id="qris_file" name="qris_file" accept="image/*" required style="border: none; padding: 0.5rem 0;">
                        <small style="color: var(--admin-text-secondary); font-size: 0.75rem;">Mendukung format JPG, JPEG, PNG, WEBP. Ukuran file maksimal 3 MB.</small>
                    </div>
                    
                    <button type="submit" name="update_qris" class="btn-admin btn-admin-primary" style="justify-content: center; margin-top: 1rem; width: 100%;">
                        📤 Unggah & Perbarui QRIS
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
