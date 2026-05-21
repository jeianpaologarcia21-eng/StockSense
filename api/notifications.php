<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'fetch';

if ($action === 'fetch') {
    // 1. Auto-generate notifications based on current inventory
    generate_notifications($pdo);

    // 2. Fetch unread notifications
    $stmt = $pdo->query("
        SELECT n.*, p.product_name, p.quantity, p.expiration_date 
        FROM notifications n 
        JOIN products p ON n.product_id = p.id 
        WHERE n.is_read = 0 
        ORDER BY 
            CASE n.type 
                WHEN 'out_of_stock' THEN 1
                WHEN 'expired' THEN 2
                WHEN 'expiring_7' THEN 3
                WHEN 'low_stock' THEN 4
                WHEN 'expiring_30' THEN 5
                ELSE 6 
            END ASC,
            n.created_at DESC
    ");
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'notifications' => $notifications]);
    exit;
}

if ($action === 'mark_read') {
    $id = $_POST['id'] ?? null;
    if ($id === 'all') {
        $stmt = $pdo->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    } elseif (is_numeric($id)) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        $stmt->execute([$id]);
    }
    echo json_encode(['success' => true]);
    exit;
}

function generate_notifications($pdo) {
    // Out of Stock
    $stmt = $pdo->query("SELECT id, product_name FROM products WHERE quantity <= 0");
    foreach($stmt->fetchAll() as $p) {
        check_and_insert($pdo, $p['id'], 'out_of_stock', "{$p['product_name']} is out of stock");
    }

    // Low Stock (but not out of stock)
    $stmt = $pdo->query("SELECT id, product_name, quantity, reorder_level FROM products WHERE quantity > 0 AND quantity <= reorder_level");
    foreach($stmt->fetchAll() as $p) {
        check_and_insert($pdo, $p['id'], 'low_stock', "{$p['product_name']} stock is below reorder level ({$p['quantity']} remaining)");
    }

    // Expired
    $stmt = $pdo->query("SELECT id, product_name FROM products WHERE expiration_date IS NOT NULL AND expiration_date < CURDATE()");
    foreach($stmt->fetchAll() as $p) {
        check_and_insert($pdo, $p['id'], 'expired', "{$p['product_name']} has expired");
    }

    // Expiring in 7 days
    $stmt = $pdo->query("SELECT id, product_name, DATEDIFF(expiration_date, CURDATE()) as days_left FROM products WHERE expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
    foreach($stmt->fetchAll() as $p) {
        check_and_insert($pdo, $p['id'], 'expiring_7', "{$p['product_name']} expires in {$p['days_left']} days");
    }

    // Expiring in 30 days (excluding those within 7 days)
    $stmt = $pdo->query("SELECT id, product_name, DATEDIFF(expiration_date, CURDATE()) as days_left FROM products WHERE expiration_date IS NOT NULL AND expiration_date > DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND expiration_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    foreach($stmt->fetchAll() as $p) {
        check_and_insert($pdo, $p['id'], 'expiring_30', "{$p['product_name']} expires in {$p['days_left']} days");
    }
}

function check_and_insert($pdo, $product_id, $type, $message) {
    // If there is an UNREAD notification of this type for this product, don't insert another.
    $check = $pdo->prepare("SELECT id FROM notifications WHERE product_id = ? AND type = ? AND is_read = 0");
    $check->execute([$product_id, $type]);
    if ($check->fetch()) return;

    // If it was already generated and read recently (e.g., within the last 24 hours), don't insert to avoid spamming
    $check_recent = $pdo->prepare("SELECT id FROM notifications WHERE product_id = ? AND type = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $check_recent->execute([$product_id, $type]);
    if ($check_recent->fetch()) return;

    $insert = $pdo->prepare("INSERT INTO notifications (product_id, type, message) VALUES (?, ?, ?)");
    $insert->execute([$product_id, $type, $message]);
}
