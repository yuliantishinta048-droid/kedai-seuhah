<?php
/**
 * API Endpoint: Update Order / Payment Status
 * Updates status of order preparation, payment, and handles table state changes.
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Metode request tidak didukung.'
    ]);
    exit;
}

$input_raw = file_get_contents('php://input');
$data = json_decode($input_raw, true);

if (!$data) {
    echo json_encode([
        'success' => false,
        'message' => 'Format request tidak valid.'
    ]);
    exit;
}

$order_id = isset($data['order_id']) ? intval($data['order_id']) : 0;
$status = isset($data['status']) ? sanitize($data['status']) : '';
$payment_status = isset($data['payment_status']) ? sanitize($data['payment_status']) : '';

if ($order_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID pesanan tidak valid.'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Check if order exists
    $order_stmt = $pdo->prepare("SELECT table_id, status FROM orders WHERE id = ?");
    $order_stmt->execute([$order_id]);
    $order = $order_stmt->fetch();
    
    if (!$order) {
        throw new Exception("Pesanan tidak ditemukan.");
    }
    
    $table_id = $order['table_id'];
    $success_msg = '';
    
    // 1. Handle Order Preparation Status Update
    if (!empty($status)) {
        if (!in_array($status, ['Menunggu', 'Diproses', 'Siap Diambil', 'Selesai'])) {
            throw new Exception("Status persiapan tidak valid.");
        }
        
        $update_stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $update_stmt->execute([$status, $order_id]);
        $success_msg = "Status pesanan diubah ke '{$status}'.";
        
        // Logical Trigger: If status is 'Selesai' (Finished/Served)
        if ($status === 'Selesai') {
            // Auto mark payment as Success
            $pay_stmt = $pdo->prepare("UPDATE payments SET status = 'Success' WHERE order_id = ?");
            $pay_stmt->execute([$order_id]);
            
            // Auto free up table (status = 'empty')
            if ($table_id) {
                $table_stmt = $pdo->prepare("UPDATE dining_tables SET status = 'empty' WHERE id = ?");
                $table_stmt->execute([$table_id]);
            }
            $success_msg = "Pesanan diselesaikan. Meja telah dikosongkan kembali.";
        }
    }
    
    // 2. Handle Payment Status Update
    if (!empty($payment_status)) {
        if (!in_array($payment_status, ['Pending', 'Success', 'Failed'])) {
            throw new Exception("Status pembayaran tidak valid.");
        }
        
        $update_pay_stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE order_id = ?");
        $update_pay_stmt->execute([$payment_status, $order_id]);
        $success_msg = "Status pembayaran diubah ke '{$payment_status}'.";
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => $success_msg
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
