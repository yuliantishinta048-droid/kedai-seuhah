<?php
/**
 * Admin Login Page
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect to dashboard
if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(sanitize($_POST['username']));
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error_msg = 'Username dan password wajib diisi!';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Login success, setup session
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_name'] = $user['name'];
                
                header('Location: dashboard.php');
                exit;
            } else {
                $error_msg = 'Username atau password salah!';
            }
        } catch (PDOException $e) {
            $error_msg = 'Kesalahan database: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Kedai Seuhah</title>
    <!-- Use admin CSS -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-body">

    <div class="login-container">
        <div class="login-logo">
            <img src="../assets/images/logo.png" alt="Kedai Seuhah Logo">
            <h1>Kedai Seuhah</h1>
            <p style="color: var(--admin-text-secondary); font-size: 0.85rem; margin-top: 5px;">Sistem Pemesanan QR Code</p>
        </div>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="admin-form">
            <div class="admin-form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required placeholder="Masukkan username..." autocomplete="off" autofocus>
            </div>
            
            <div class="admin-form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Masukkan password...">
            </div>
            
            <button type="submit" class="btn-admin btn-admin-primary" style="width: 100%; justify-content: center; margin-top: 1rem; padding: 0.85rem;">
                Masuk Ke Dashboard
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="../index.php" style="color: var(--admin-text-secondary); font-size: 0.8rem; text-decoration: none;">&larr; Kembali ke Menu Pembeli</a>
        </div>
    </div>

</body>
</html>
