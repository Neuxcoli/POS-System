<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if ($method == 'GET') {
    // Get all products
    $result = $conn->query("SELECT * FROM products");
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'price' => (float)$row['price'],
            'stock' => (int)$row['stock'],
            'sold' => 0,
            'category' => $row['category']
        ];
    }
    echo json_encode(['success' => true, 'data' => $products]);
}

elseif ($method == 'POST') {
    // Add new product
    $stmt = $conn->prepare("INSERT INTO products (name, price, stock, category) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdis", $input['name'], $input['price'], $input['stock'], $input['category']);
    
    if ($stmt->execute()) {
        // Log action
        $logStmt = $conn->prepare("INSERT INTO product_logs (user_id, username, product_name, action, new_stock) VALUES (?, ?, ?, 'add', ?)");
        $logStmt->bind_param("issi", $input['user_id'], $input['username'], $input['name'], $input['stock']);
        $logStmt->execute();
        
        echo json_encode(['success' => true]);
    }
}

elseif ($method == 'PUT') {
    // Restock product
    $stmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    $stmt->bind_param("ii", $input['quantity_change'], $input['product_id']);
    
    if ($stmt->execute()) {
        // Log restock
        $logStmt = $conn->prepare("INSERT INTO product_logs (user_id, username, product_name, action, quantity_change) VALUES (?, ?, ?, 'restock', ?)");
        $logStmt->bind_param("issi", $input['user_id'], $input['username'], $input['product_name'], $input['quantity_change']);
        $logStmt->execute();
        
        echo json_encode(['success' => true]);
    }
}

elseif ($method == 'DELETE') {
    // Remove product
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $input['product_id']);
    
    if ($stmt->execute()) {
        // Log removal
        $logStmt = $conn->prepare("INSERT INTO product_logs (user_id, username, product_name, action) VALUES (?, ?, ?, 'remove')");
        $logStmt->bind_param("iss", $input['user_id'], $input['username'], $input['product_name']);
        $logStmt->execute();
        
        echo json_encode(['success' => true]);
    }
}
?>