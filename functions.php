<?php
/**
 * Global helper functions for Kedai Seuhah
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize input data to prevent XSS
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format number as Indonesian Rupiah (Rp)
 */
function format_rupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

/**
 * Check if admin is currently logged in
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require admin login, redirect if not authenticated
 */
function require_admin_login() {
    if (!is_admin_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Get system setting value by key
 */
function get_setting($key) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT value_text FROM settings WHERE key_name = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['value_text'] : '';
    } catch (PDOException $e) {
        return '';
    }
}

/**
 * Update system setting value
 */
function update_setting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (key_name, value_text) VALUES (?, ?) 
                                ON DUPLICATE KEY UPDATE value_text = ?");
        return $stmt->execute([$key, $value, $value]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Generate automatic sequential order number for today
 * Format: KS-YYYYMMDD-XXXX (e.g. KS-20260615-0001)
 */
function generate_order_number() {
    global $pdo;
    $date = date('Ymd');
    $prefix = "KS-" . $date . "-";
    
    try {
        // Count today's orders
        $stmt = $pdo->prepare("SELECT COUNT(*) as today_count FROM orders WHERE order_number LIKE ?");
        $stmt->execute([$prefix . "%"]);
        $row = $stmt->fetch();
        
        $next_num = $row['today_count'] + 1;
        // Pad with zeros to 4 digits
        return $prefix . str_pad($next_num, 4, '0', STR_PAD_LEFT);
    } catch (PDOException $e) {
        // Fallback to timestamp if database fails
        return "KS-" . date('YmdHis') . "-" . rand(1000, 9999);
    }
}
?>
