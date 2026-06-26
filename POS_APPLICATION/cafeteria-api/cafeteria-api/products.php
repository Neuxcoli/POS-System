<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            getProducts();
            break;
        case 'POST':
            addProduct();
            break;
        case 'PUT':
            updateProduct();
            break;
        case 'DELETE':
            deleteProduct();
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getProducts() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM products ORDER BY category, name");
    $products = $stmt->fetchAll();
    echo json_encode($products);
}

function addProduct() {
    global $pdo;
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['name']) || !isset($data['price']) || !isset($data['stock']) || !isset($data['category'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO products (name, price, stock, category, sold) VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([
        $data['name'],
        $data['price'],
        $data['stock'],
        $data['category']
    ]);
    
    $id = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'id' => $id, 'message' => 'Product added successfully']);
}

function updateProduct() {
    global $pdo;
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Product ID is required']);
        return;
    }
    
    if (isset($data['stock']) && isset($data['quantity'])) {
        // Restock operation
        $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $stmt->execute([$data['quantity'], $data['id']]);
        echo json_encode(['success' => true, 'message' => 'Product restocked successfully']);
    } else {
        // Update product details
        $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ?, category = ? WHERE id = ?");
        $stmt->execute([
            $data['name'],
            $data['price'],
            $data['stock'],
            $data['category'],
            $data['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
    }
}
function deleteProduct() {
    global $pdo;
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Product ID is required']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$data['id']]);
    
    $rowsAffected = $stmt->rowCount();
    
    if ($rowsAffected > 0) {
        echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found with ID: ' . $data['id']]);
    }
}