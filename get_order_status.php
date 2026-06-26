<?php
/**
 * API Endpoint: Get Order Status
 * Returns JSON with order and payment status
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$order_number = isset($_GET['order']) ? sanitize($_GET['order']) : '';

if (empty($order_number)) {
    echo json_encode([
        'success' => false,
        'message' => 'Parameter order number kosong.'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT o.status, p.status as payment_status 
                           FROM orders o 
                           LEFT JOIN payments p ON o.id = p.order_id 
                           WHERE o.order_number = ?");
    $stmt->execute([$order_number]);
    $order = $stmt->fetch();
    
    if ($order) {
        echo json_encode([
            'success' => true,
            'status' => $order['status'],
            'payment_status' => $order['payment_status']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Pesanan tidak ditemukan.'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Kesalahan database: ' . $e->getMessage()
    ]);
}
?>
