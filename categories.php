<?php
/**
 * Admin Panel: Category CRUD
 */
require_once __DIR__ . '/../includes/admin_header.php';

$success_msg = '';
$error_msg = '';

$action = isset($_GET['action']) ? sanitize($_GET['action']) : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Helper function to slugify text
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// --- HANDLE POST SUBMISSIONS (Add & Edit) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = trim(sanitize($_POST['name']));
        $slug = slugify($name);
        
        if (empty($name)) {
            $error_msg = 'Nama kategori tidak boleh kosong!';
        } else {
            try {
                // Check if slug exists
                $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ?");
                $check->execute([$slug]);
                if ($check->fetchColumn() > 0) {
                    // Append random number to ensure slug uniqueness
                    $slug .= '-' . rand(10, 99);
                }
                
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
                $stmt->execute([$name, $slug]);
                $success_msg = "Kategori '{$name}' berhasil ditambahkan!";
            } catch (PDOException $e) {
                $error_msg = 'Gagal menambahkan kategori: ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['edit_category'])) {
        $name = trim(sanitize($_POST['name']));
        $slug = slugify($name);
        
        if (empty($name) || $id <= 0) {
            $error_msg = 'Data kategori tidak lengkap!';
        } else {
            try {
                // Check if slug exists for other records
                $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = ? AND id != ?");
                $check->execute([$slug, $id]);
                if ($check->fetchColumn() > 0) {
                    $slug .= '-' . rand(10, 99);
                }
                
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $id]);
                $success_msg = "Kategori berhasil diperbarui!";
                
                // Redirect back to list
                header("Refresh: 1; URL=categories.php");
            } catch (PDOException $e) {
                $error_msg = 'Gagal memperbarui kategori: ' . $e->getMessage();
            }
        }
    }
}

// --- HANDLE DELETE ACTION ---
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $success_msg = "Kategori berhasil dihapus!";
        header("Refresh: 1; URL=categories.php");
    } catch (PDOException $e) {
        $error_msg = 'Gagal menghapus kategori: ' . $e->getMessage();
    }
}

// --- FETCH CATEGORIES ---
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
    $error_msg = 'Gagal memuat kategori: ' . $e->getMessage();
}

// --- FETCH CATEGORY DETAILS FOR EDIT ---
$edit_cat = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $edit_cat = $stmt->fetch();
}
?>

<!-- Alert System -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr; gap: 1.5rem; align-items: start;">
  <div class="main-grid">
    
        <!-- Categories List Panel -->
        <div class="crud-panel">
            <div class="crud-header">
                <h2 class="crud-title">📋 Daftar Kategori Menu</h2>
            </div>
            
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Slug</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">Belum ada data kategori.</td>
                            </tr>
                        <?php else: $no = 1; foreach ($categories as $cat): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                                <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                                <td>
                                    <a href="categories.php?action=edit&id=<?= $cat['id'] ?>" class="btn-admin btn-admin-edit">✏️ Edit</a>
                                    <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn-admin btn-admin-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini? Seluruh menu terkait akan berubah menjadi tanpa kategori.')">🗑️ Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Add / Edit Category Panel -->
        <div class="crud-panel">
            <?php if ($edit_cat): ?>
                <div class="crud-header">
                    <h2 class="crud-title">✏️ Edit Kategori</h2>
                </div>
                <form method="POST" action="" class="admin-form">
                    <div class="admin-form-group">
                        <label for="name">Nama Kategori</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($edit_cat['name']) ?>" required autocomplete="off" autofocus>
                    </div>
                    <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                        <button type="submit" name="edit_category" class="btn-admin btn-admin-primary" style="flex-grow: 1; justify-content: center;">Simpan Perubahan</button>
                        <a href="categories.php" class="btn-admin btn-admin-secondary">Batal</a>
                    </div>
                </form>
            <?php else: ?>
                <div class="crud-header">
                    <h2 class="crud-title">➕ Tambah Kategori Baru</h2>
                </div>
                <form method="POST" action="" class="admin-form">
                    <div class="admin-form-group">
                        <label for="name">Nama Kategori</label>
                        <input type="text" id="name" name="name" required placeholder="Contoh: Makanan Berat, Dessert..." autocomplete="off">
                    </div>
                    <button type="submit" name="add_category" class="btn-admin btn-admin-primary" style="width: 100%; justify-content: center; margin-top: 1rem;">
                        Simpan Kategori
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
