<?php
/**
 * API Endpoint: Get Orders & Statistics
 * Returns JSON containing orders grouped by status and current dashboard stats.
 * Securely checks admin session.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Auth Guard: Admin check
if (!is_admin_logged_in()) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access.'
    ]);
    exit;
}

try {
    // 1. Fetch orders
    // Active orders (Waiting, Cooking, Ready) + Completed orders from today
    $today_date = date('Y-m-d');
    
    $stmt = $pdo->prepare("SELECT o.*, t.table_number, p.method as payment_method, p.status as payment_status 
                           FROM orders o 
                           LEFT JOIN dining_tables t ON o.table_id = t.id 
                           LEFT JOIN payments p ON o.id = p.order_id 
                           WHERE o.status != 'Selesai' OR DATE(o.created_at) = ?
                           ORDER BY o.created_at DESC");
    $stmt->execute([$today_date]);
    $orders_raw = $stmt->fetchAll();
    
    // Group orders and gather IDs to fetch items in one query
    $orders = [
        'Menunggu' => [],
        'Diproses' => [],
        'Siap Diambil' => [],
        'Selesai' => []
    ];
    
    $order_ids = [];
    foreach ($orders_raw as $o) {
        $order_ids[] = $o['id'];
    }
    
    $items_by_order = [];
    if (!empty($order_ids)) {
        // Fetch items for all these orders in a single query (optimized)
        $in_clause = implode(',', array_fill(0, count($order_ids), '?'));
        $item_stmt = $pdo->prepare("SELECT oi.*, m.name as menu_name 
                                    FROM order_items oi 
                                    LEFT JOIN menus m ON oi.menu_id = m.id 
                                    WHERE oi.order_id IN ($in_clause)");
        $item_stmt->execute($order_ids);
        $items_raw = $item_stmt->fetchAll();
        
        foreach ($items_raw as $item) {
            $items_by_order[$item['order_id']][] = [
                'name' => $item['menu_name'] ?: 'Menu Terhapus',
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'notes' => $item['notes']
            ];
        }
    }
    
    foreach ($orders_raw as $o) {
        $o_id = $o['id'];
        $o['items'] = isset($items_by_order[$o_id]) ? $items_by_order[$o_id] : [];
        $o['time_ago'] = date('H:i', strtotime($o['created_at']));
        
        // Push to appropriate category
        if (isset($orders[$o['status']])) {
            // Only show last 8 completed orders in the completed column to keep screen tidy
            if ($o['status'] === 'Selesai' && count($orders['Selesai']) >= 8) {
                continue;
            }
            $orders[$o['status']][] = $o;
        }
    }
    
    // 2. Fetch statistics
    $today = date('Y-m-d');
    $month = date('Y-m');

    // Today's revenue
    $stmt = $pdo->prepare("SELECT SUM(o.total_price) as today_rev 
                           FROM orders o 
                           LEFT JOIN payments p ON o.id = p.order_id
                           WHERE DATE(o.created_at) = ? AND (o.status = 'Selesai' OR p.status = 'Success')");
    $stmt->execute([$today]);
    $today_rev = floatval($stmt->fetch()['today_rev'] ?: 0);

    // Month's revenue
    $stmt = $pdo->prepare("SELECT SUM(o.total_price) as month_rev 
                           FROM orders o 
                           LEFT JOIN payments p ON o.id = p.order_id
                           WHERE DATE_FORMAT(o.created_at, '%Y-%m') = ? AND (o.status = 'Selesai' OR p.status = 'Success')");
    $stmt->execute([$month]);
    $month_rev = floatval($stmt->fetch()['month_rev'] ?: 0);

    // Active orders
    $stmt = $pdo->query("SELECT COUNT(*) as active_count FROM orders WHERE status != 'Selesai'");
    $active_count = intval($stmt->fetch()['active_count'] ?: 0);

    // Occupied tables
    $stmt = $pdo->query("SELECT COUNT(*) as occupied_count FROM dining_tables WHERE status = 'occupied'");
    $occupied_count = intval($stmt->fetch()['occupied_count'] ?: 0);
    
    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'stats' => [
            'today_revenue' => $today_rev,
            'today_revenue_formatted' => format_rupiah($today_rev),
            'month_revenue' => $month_rev,
            'month_revenue_formatted' => format_rupiah($month_rev),
            'active_orders' => $active_count,
            'occupied_tables' => $occupied_count
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Kesalahan database: ' . $e->getMessage()
    ]);
}
?>
