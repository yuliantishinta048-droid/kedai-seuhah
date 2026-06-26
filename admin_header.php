<?php
/**
 * Shared Admin Header template for Kedai Seuhah Management Panel
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Auth Guard: Admin must be logged in
require_admin_login();

$restaurant_name = get_setting('restaurant_name') ?: 'Kedai Seuhah';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?= htmlspecialchars($restaurant_name) ?></title>
    
    <!-- Admin styling -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="../assets/images/logo.png" alt="Logo">
            <span class="sidebar-brand-name">Admin Seuhah</span>
        </div>
        
        <ul class="sidebar-menu">
            <li class="sidebar-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li class="sidebar-item <?= $current_page === 'menus.php' ? 'active' : '' ?>">
                <a href="menus.php">
                    <span>🍔</span> Menu Makanan
                </a>
            </li>
            <li class="sidebar-item <?= $current_page === 'categories.php' ? 'active' : '' ?>">
                <a href="categories.php">
                    <span>📁</span> Kategori Menu
                </a>
            </li>
            <li class="sidebar-item <?= $current_page === 'tables.php' ? 'active' : '' ?>">
                <a href="tables.php">
                    <span>📍</span> Nomor Meja & QR
                </a>
            </li>
            <li class="sidebar-item <?= $current_page === 'qris_settings.php' ? 'active' : '' ?>">
                <a href="qris_settings.php">
                    <span>🖼️</span> Gambar QRIS
                </a>
            </li>
            <li class="sidebar-item <?= $current_page === 'reports.php' ? 'active' : '' ?>">
                <a href="reports.php">
                    <span>📈</span> Laporan Penjualan
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-admin btn-admin-danger" style="width: 100%; display: flex; justify-content: center; align-items: center;">
                <span>🚪</span> Keluar
            </a>
        </div>
    </aside>

    <!-- Main Panel Container -->
    <main class="admin-panel">
        <div class="admin-header">
            <div>
                <h1 class="admin-title">Panel Pengelolaan</h1>
                <p style="color: var(--admin-text-secondary); font-size: 0.85rem; margin-top: 2px;">Kelola sistem pemesanan Kedai Seuhah Anda</p>
            </div>
            <div class="admin-user">
                <span>👤</span>
                <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong>
            </div>
        </div>
