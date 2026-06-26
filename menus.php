<?php
/**
 * Admin Panel: Menu CRUD with secure Image Uploads
 */
require_once __DIR__ . '/../includes/admin_header.php';

$success_msg = '';
$error_msg = '';

$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Set upload directory path
$upload_dir = __DIR__ . '/../uploads/menus/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Fetch categories for select dropdown
try {
    $cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $cat_stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// --- HANDLE POST SUBMISSIONS (Add & Edit Menu) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(sanitize($_POST['name']));
    $category_id = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? intval($_POST['category_id']) : null;
    $price = floatval($_POST['price']);
    $description = trim(sanitize($_POST['description']));
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    if (empty($name) || $price <= 0) {
        $error_msg = 'Nama menu dan harga yang valid wajib diisi!';
    } else {
        // Image Upload Logic
        $image_name = 'default-menu.jpg'; // default fallback
        $upload_ok = true;
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_name = $_FILES['image']['name'];
            $file_size = $_FILES['image']['size'];
            
            // Validate extension
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array($ext, $allowed_exts)) {
                $error_msg = 'Format gambar tidak didukung! Gunakan JPG, JPEG, PNG, atau WEBP.';
                $upload_ok = false;
            } elseif ($file_size > 2 * 1024 * 1024) { // 2MB max
                $error_msg = 'Ukuran gambar maksimal adalah 2MB!';
                $upload_ok = false;
            } else {
                // Generate unique name
                $image_name = 'menu_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (!move_uploaded_file($file_tmp, $upload_dir . $image_name)) {
                    $error_msg = 'Gagal menyimpan berkas gambar ke server.';
                    $upload_ok = false;
                }
            }
        } elseif (isset($_POST['existing_image'])) {
            // Keep old image on update if no new upload
            $image_name = sanitize($_POST['existing_image']);
        }

        if ($upload_ok) {
            if (isset($_POST['add_menu'])) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO menus (category_id, name, description, price, image, is_available) 
                                           VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$category_id, $name, $description, $price, $image_name, $is_available]);
                    $success_msg = "Menu '{$name}' berhasil ditambahkan!";
                    header("Refresh: 1; URL=menus.php");
                } catch (PDOException $e) {
                    $error_msg = 'Gagal menambahkan menu ke database: ' . $e->getMessage();
                }
            }
            
            if (isset($_POST['edit_menu']) && $id > 0) {
                try {
                    // If a new image was uploaded and there was an old custom image, delete the old custom image file
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && isset($_POST['existing_image'])) {
                        $old_image = $_POST['existing_image'];
                        if ($old_image !== 'default-menu.jpg' && file_exists($upload_dir . $old_image)) {
                            unlink($upload_dir . $old_image);
                        }
                    }
                    
                    $stmt = $pdo->prepare("UPDATE menus 
                                           SET category_id = ?, name = ?, description = ?, price = ?, image = ?, is_available = ? 
                                           WHERE id = ?");
                    $stmt->execute([$category_id, $name, $description, $price, $image_name, $is_available, $id]);
                    $success_msg = "Menu berhasil diperbarui!";
                    header("Refresh: 1; URL=menus.php");
                } catch (PDOException $e) {
                    $error_msg = 'Gagal memperbarui menu: ' . $e->getMessage();
                }
            }
        }
    }
}

// --- HANDLE DELETE ACTION ---
if ($action === 'delete' && $id > 0) {
    try {
        // Fetch image filename first to delete it
        $stmt = $pdo->prepare("SELECT image FROM menus WHERE id = ?");
        $stmt->execute([$id]);
        $menu = $stmt->fetch();
        
        if ($menu) {
            $image_file = $menu['image'];
            // Delete image file from folder if not default placeholder
            if ($image_file !== 'default-menu.jpg' && file_exists($upload_dir . $image_file)) {
                unlink($upload_dir . $image_file);
            }
            
            $del_stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
            $del_stmt->execute([$id]);
            $success_msg = "Menu berhasil dihapus dari sistem.";
            header("Refresh: 1; URL=menus.php");
        }
    } catch (PDOException $e) {
        $error_msg = 'Gagal menghapus menu: ' . $e->getMessage();
    }
}

// --- FETCH ALL MENU ITEMS ---
try {
    $stmt = $pdo->query("SELECT m.*, c.name as category_name 
                           FROM menus m 
                           LEFT JOIN categories c ON m.category_id = c.id 
                           ORDER BY c.name ASC, m.name ASC");
    $menus = $stmt->fetchAll();
} catch (PDOException $e) {
    $menus = [];
    $error_msg = 'Gagal memuat menu: ' . $e->getMessage();
}

// --- FETCH DETAILS FOR EDIT ---
$edit_menu = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM menus WHERE id = ?");
    $stmt->execute([$id]);
    $edit_menu = $stmt->fetch();
}
?>

<!-- Alert Panel -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<!-- Edit / Add Mode Selector -->
<?php if ($action === 'edit' && $edit_menu): ?>
    <div class="crud-panel">
        <div class="crud-header">
            <h2 class="crud-title">✏️ Edit Menu</h2>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="existing_image" value="<?= htmlspecialchars($edit_menu['image']) ?>">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="admin-form-group">
                    <label for="name">Nama Menu *</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($edit_menu['name']) ?>" required autocomplete="off">
                </div>
                
                <div class="admin-form-group">
                    <label for="category_id">Kategori Menu</label>
                    <select id="category_id" name="category_id">
                        <option value="">-- Tanpa Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $edit_menu['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="admin-form-group">
                    <label for="price">Harga Menu (Rupiah) *</label>
                    <input type="number" id="price" name="price" value="<?= $edit_menu['price'] ?>" required min="0" step="100">
                </div>
                
                <div class="admin-form-group" style="justify-content: center;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-top: 1.5rem; cursor: pointer;">
                        <input type="checkbox" name="is_available" value="1" <?= $edit_menu['is_available'] ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                        <span>Tersedia / Ready Stock</span>
                    </label>
                </div>
            </div>

            <div class="admin-form-group">
                <label for="description">Deskripsi Rasa/Menu</label>
                <textarea id="description" name="description" rows="3"><?= htmlspecialchars($edit_menu['description'] ?: '') ?></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: 100px 1fr; gap: 1rem; align-items: center;">
                <?php 
                    $cur_img = '../assets/images/default-menu.jpg';
                    if (!empty($edit_menu['image'])) {
                        if (file_exists($upload_dir . $edit_menu['image'])) {
                            $cur_img = '../uploads/menus/' . $edit_menu['image'];
                        }
                    }
                ?>
                <img src="<?= $cur_img ?>" alt="Current Menu" style="width: 80px; height: 80px; border-radius: 8px; object-fit: cover; border: 1px solid var(--admin-border);">
                <div class="admin-form-group">
                    <label for="image">Ganti Foto Menu (Maks 2MB)</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
            </div>

            <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                <button type="submit" name="edit_menu" class="btn-admin btn-admin-primary" style="flex-grow: 1; justify-content: center;">Simpan Perubahan</button>
                <a href="menus.php" class="btn-admin btn-admin-secondary">Batal</a>
            </div>
        </form>
    </div>
<?php elseif ($action === 'add'): ?>
    <div class="crud-panel">
        <div class="crud-header">
            <h2 class="crud-title">➕ Tambah Menu Baru</h2>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" class="admin-form">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="admin-form-group">
                    <label for="name">Nama Menu *</label>
                    <input type="text" id="name" name="name" required placeholder="Contoh: Nasi Goreng Seuhah..." autocomplete="off">
                </div>
                
                <div class="admin-form-group">
                    <label for="category_id">Kategori Menu</label>
                    <select id="category_id" name="category_id">
                        <option value="">-- Tanpa Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="admin-form-group">
                    <label for="price">Harga Menu (Rupiah) *</label>
                    <input type="number" id="price" name="price" required placeholder="Contoh: 15000" min="0" step="100">
                </div>
                
                <div class="admin-form-group" style="justify-content: center;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-top: 1.5rem; cursor: pointer;">
                        <input type="checkbox" name="is_available" value="1" checked style="width: 18px; height: 18px;">
                        <span>Tersedia / Ready Stock</span>
                    </label>
                </div>
            </div>

            <div class="admin-form-group">
                <label for="description">Deskripsi Rasa/Menu</label>
                <textarea id="description" name="description" rows="3" placeholder="Masukkan rincian bahan atau tingkat kepedasan..."></textarea>
            </div>
            
            <div class="admin-form-group">
                <label for="image">Foto Menu (Maks 2MB)</label>
                <input type="file" id="image" name="image" accept="image/*">
            </div>

            <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                <button type="submit" name="add_menu" class="btn-admin btn-admin-primary" style="flex-grow: 1; justify-content: center;">Simpan Menu Baru</button>
                <a href="menus.php" class="btn-admin btn-admin-secondary">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Menus Table Listing -->
<?php if ($action !== 'add' && $action !== 'edit'): ?>
    <div class="crud-panel">
        <div class="crud-header">
            <h2 class="crud-title">📋 Daftar Menu Makanan & Minuman</h2>
            <a href="menus.php?action=add" class="btn-admin btn-admin-primary">➕ Tambah Menu Baru</a>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($menus)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">Belum ada data menu. Silakan tambahkan menu baru.</td>
                        </tr>
                    <?php else: foreach ($menus as $m): 
                        $img_src = '../assets/images/default-menu.jpg';
                        if (!empty($m['image'])) {
                            if (file_exists($upload_dir . $m['image'])) {
                                $img_src = '../uploads/menus/' . $m['image'];
                            }
                        }
                    ?>
                        <tr>
                            <td>
                                <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($m['name']) ?>" class="thumbnail-table">
                            </td>
                            <td>
                                <strong style="color: var(--admin-text);"><?= htmlspecialchars($m['name']) ?></strong>
                                <br><small><?= htmlspecialchars($m['description'] ?: 'Tidak ada deskripsi.') ?></small>
                            </td>
                            <td>
                                <span style="background-color: var(--bg-admin-surface); padding: 4px 8px; border-radius: 4px; font-size: 0.8rem;">
                                    <?= htmlspecialchars($m['category_name'] ?: 'Tanpa Kategori') ?>
                                </span>
                            </td>
                            <td style="font-weight: 700; color: var(--admin-primary); font-family: 'Outfit';">
                                <?= format_rupiah($m['price']) ?>
                            </td>
                            <td>
                                <?php if ($m['is_available']): ?>
                                    <span class="payment-badge success">Tersedia</span>
                                <?php else: ?>
                                    <span class="payment-badge failed">Habis</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="menus.php?action=edit&id=<?= $m['id'] ?>" class="btn-admin btn-admin-edit">✏️ Edit</a>
                                <a href="menus.php?action=delete&id=<?= $m['id'] ?>" class="btn-admin btn-admin-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus menu ini? Tindakan ini permanen.')">🗑️ Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
