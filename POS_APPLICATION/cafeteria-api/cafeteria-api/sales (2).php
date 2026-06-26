<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if ($method == 'POST') {
    // Create new sale
    $stmt = $conn->prepare("INSERT INTO sales (user_id, total_amount) VALUES (?, ?)");
    $stmt->bind_param("id", $input['user_id'], $input['total_amount']);
    $stmt->execute();
    $sale_id = $conn->insert_id;
    
    // Save sale items
    foreach ($input['items'] as $item) {
        $itemStmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, product_name, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        $itemStmt->bind_param("iisidi", $sale_id, $item['product_id'], $item['product_name'], $item['quantity'], $item['price'], $item['subtotal']);
        $itemStmt->execute();
        
        // Update product stock
        $updateStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $updateStmt->bind_param("ii", $item['quantity'], $item['product_id']);
        $updateStmt->execute();
    }
    
    echo json_encode(['success' => true]);
}

elseif ($method == 'GET' && isset($_GET['daily'])) {
    // Get today's sales
    $today = date('Y-m-d');
    $result = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = '$today'");
    $row = $result->fetch_assoc();
    
    echo json_encode(['success' => true, 'data' => ['total' => $row['total'] ?? 0]]);
}
?>