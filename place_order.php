<?php
/**
 * API Endpoint: Place Order
 * Handles customer checkout submission securely with database transaction
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Metode request tidak didukung.'
    ]);
    exit;
}

// Get raw JSON body
$input_raw = file_get_contents('php://input');
$data = json_decode($input_raw, true);

if (!$data) {
    echo json_encode([
        'success' => false,
        'message' => 'Format request tidak valid.'
    ]);
    exit;
}

// Extract and sanitize fields
$customer_name = isset($data['customer_name']) ? trim(sanitize($data['customer_name'])) : '';
$table_number = isset($data['table_number']) ? trim(sanitize($data['table_number'])) : '';
$payment_method = isset($data['payment_method']) ? trim(sanitize($data['payment_method'])) : '';
$order_notes = isset($data['order_notes']) ? trim(sanitize($data['order_notes'])) : '';
$items = isset($data['items']) ? $data['items'] : [];

// Validations
if (empty($customer_name)) {
    echo json_encode(['success' => false, 'message' => 'Nama pelanggan wajib diisi!']);
    exit;
}
if (empty($table_number)) {
    echo json_encode(['success' => false, 'message' => 'Nomor meja wajib dipilih!']);
    exit;
}
if (!in_array($payment_method, ['QRIS', 'Cash'])) {
    echo json_encode(['success' => false, 'message' => 'Metode pembayaran tidak valid!']);
    exit;
}
if (empty($items) || !is_array($items)) {
    echo json_encode(['success' => false, 'message' => 'Keranjang pesanan kosong!']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // 1. Find the table ID
    $table_stmt = $pdo->prepare("SELECT id FROM dining_tables WHERE table_number = ?");
    $table_stmt->execute([$table_number]);
    $table = $table_stmt->fetch();
    
    if (!$table) {
        // Create table dynamically if not exists (fail-safe)
        $insert_table = $pdo->prepare("INSERT INTO dining_tables (table_number, status) VALUES (?, 'occupied')");
        $insert_table->execute([$table_number]);
        $table_id = $pdo->lastInsertId();
    } else {
        $table_id = $table['id'];
        // Update table status to occupied
        $update_table = $pdo->prepare("UPDATE dining_tables SET status = 'occupied' WHERE id = ?");
        $update_table->execute([$table_id]);
    }
    
    // 2. Validate items and calculate total price directly from DB to prevent tampering
    $total_price = 0;
    $validated_items = [];
    
    foreach ($items as $item) {
        $menu_id = isset($item['id']) ? intval($item['id']) : 0;
        $quantity = isset($item['quantity']) ? intval($item['quantity']) : 0;
        $item_notes = isset($item['notes']) ? trim(sanitize($item['notes'])) : '';
        
        if ($menu_id <= 0 || $quantity <= 0) {
            throw new Exception("Item pesanan tidak valid.");
        }
        
        // Fetch menu details from database
        $menu_stmt = $pdo->prepare("SELECT price, is_available, name FROM menus WHERE id = ?");
        $menu_stmt->execute([$menu_id]);
        $menu = $menu_stmt->fetch();
        
        if (!$menu) {
            throw new Exception("Menu dengan ID #{$menu_id} tidak ditemukan.");
        }
        
        if (!$menu['is_available']) {
            throw new Exception("Maaf, menu '{$menu['name']}' sedang tidak tersedia saat ini.");
        }
        
        $price = floatval($menu['price']);
        $item_total = $price * $quantity;
        $total_price += $item_total;
        
        $validated_items[] = [
            'menu_id' => $menu_id,
            'quantity' => $quantity,
            'price' => $price,
            'notes' => $item_notes
        ];
    }
    
    // 3. Generate Order Number
    $order_number = generate_order_number();
    
    // 4. Insert Order
    $order_stmt = $pdo->prepare("INSERT INTO orders (order_number, table_id, customer_name, notes, total_price, status) 
                                 VALUES (?, ?, ?, ?, ?, 'Menunggu')");
    $order_stmt->execute([
        $order_number,
        $table_id,
        $customer_name,
        $order_notes,
        $total_price
    ]);
    $order_id = $pdo->lastInsertId();
    
    // 5. Insert Order Items
    $item_insert_stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_id, quantity, price, notes) 
                                       VALUES (?, ?, ?, ?, ?)");
    foreach ($validated_items as $v_item) {
        $item_insert_stmt->execute([
            $order_id,
            $v_item['menu_id'],
            $v_item['quantity'],
            $v_item['price'],
            $v_item['notes']
        ]);
    }
    
    // 6. Insert Payment Record
    $payment_stmt = $pdo->prepare("INSERT INTO payments (order_id, method, status) VALUES (?, ?, 'Pending')");
    $payment_stmt->execute([
        $order_id,
        $payment_method
    ]);
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Pesanan berhasil dibuat.',
        'order_number' => $order_number
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on failure
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Gagal membuat pesanan: ' . $e->getMessage()
    ]);
}
?>
