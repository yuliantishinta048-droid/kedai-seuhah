<?php
/**
 * Shared Customer Header template for Kedai Seuhah
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Get configuration settings
$restaurant_name = get_setting('restaurant_name') ?: 'Kedai Seuhah';
$restaurant_address = get_setting('restaurant_address') ?: 'Jl. Pedas Gila No. 66, Bandung';

// Check table parameter
$table_number = isset($_GET['table']) ? sanitize($_GET['table']) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Pemesanan Makanan dan Minuman Kedai Seuhah - Scan QR Code untuk pesan langsung dari meja Anda!">
    <title>Selamat Datang di <?= htmlspecialchars($restaurant_name) ?></title>
    
    <!-- Modern Styling -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Loading Spinner Indicator -->
    <div id="loading-spinner" class="spinner-container">
        <div class="spinner"></div>
    </div>

    <!-- Toast Container for Notifications -->
    <div id="toast-container" class="toast-container"></div>

    <header>
        <div class="navbar">
            <div class="brand">
                <a href="index.php<?= $table_number ? '?table=' . $table_number : '' ?>" class="brand">
                    <img src="assets/images/logo.png" alt="Kedai Seuhah Logo">
                    <div class="brand-text">
                        <span class="brand-title"><?= htmlspecialchars($restaurant_name) ?></span>
                        <span class="brand-subtitle">Level Pedasnya Menggila!</span>
                    </div>
                </a>
            </div>
            
            <div class="nav-actions">
                <!-- Theme Toggle Button -->
                <button id="theme-toggle" class="theme-toggle-btn" title="Ganti Tema" aria-label="Ganti Tema">🌙</button>
                
                <!-- Cart Trigger Button -->
                <button id="cart-trigger" class="cart-trigger" title="Lihat Keranjang" aria-label="Lihat Keranjang">
                    <!-- Shopping Cart SVG -->
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"></path>
                    </svg>
                    <span class="cart-count hidden">0</span>
                </button>
            </div>
        </div>
    </header>

    <main class="container">
        
        <?php if ($table_number): ?>
            <!-- Dynamic Scan Detection Alert -->
            <div class="table-badge">
                <div class="d-flex align-center gap-0.5">
                    <span>📍</span>
                    <span>Pemesanan aktif untuk <strong>Meja <?= htmlspecialchars($table_number) ?></strong></span>
                </div>
                <span style="font-size: 0.75rem; opacity: 0.8; background-color: var(--primary); color: #fff; padding: 2px 8px; border-radius: 4px;">QR SCANNED</span>
            </div>
        <?php endif; ?>
