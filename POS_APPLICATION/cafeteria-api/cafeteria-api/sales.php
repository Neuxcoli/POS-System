<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch($method) {
        case 'GET':
            getSales();
            break;
        case 'POST':
            completeSale();
            break;
        case 'DELETE':
            resetDailySales();
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function getSales() {
    global $pdo;
    
    // Get all sales with their items
    $stmt = $pdo->query("
        SELECT s.id, s.total, DATE_FORMAT(s.timestamp, '%b %d, %Y %h:%i %p') as timestamp
        FROM sales s
        ORDER BY s.timestamp DESC
    ");
    $sales = $stmt->fetchAll();
    
    // Get items for each sale
    foreach ($sales as &$sale) {
        $stmt = $pdo->prepare("
            SELECT product_id as id, product_name as name, quantity, price
            FROM sale_items
            WHERE sale_id = ?
        ");
        $stmt->execute([$sale['id']]);
        $sale['items'] = $stmt->fetchAll();
    }
    
    // Get daily total
    $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as daily_total FROM sales WHERE DATE(timestamp) = CURDATE()");
    $dailyTotal = $stmt->fetch()['daily_total'];
    
    echo json_encode([
        'sales' => $sales,
        'dailyTotal' => floatval($dailyTotal)
    ]);
}

function completeSale() {
    global $pdo;
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!isset($data['items']) || !isset($data['total'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Insert sale
        $stmt = $pdo->prepare("INSERT INTO sales (total, timestamp) VALUES (?, NOW())");
        $stmt->execute([$data['total']]);
        $saleId = $pdo->lastInsertId();
        
        // Insert sale items and update inventory
        foreach ($data['items'] as $item) {
            // Insert sale item
            $stmt = $pdo->prepare("INSERT INTO sale_items (sale_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $saleId,
                $item['id'],
                $item['name'],
                $item['quantity'],
                $item['price']
            ]);
            
            // Update product stock and sold count
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - ?, sold = sold + ? WHERE id = ?");
            $stmt->execute([
                $item['quantity'],
                $item['quantity'],
                $item['id']
            ]);
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Sale completed successfully', 'saleId' => $saleId]);
        
    } catch(Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function resetDailySales() {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // Get all sale IDs to delete their items first (foreign key constraint)
        $stmt = $pdo->query("SELECT id FROM sales");
        $saleIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Delete all sale items
        if (!empty($saleIds)) {
            $placeholders = str_repeat('?,', count($saleIds) - 1) . '?';
            $stmt = $pdo->prepare("DELETE FROM sale_items WHERE sale_id IN ($placeholders)");
            $stmt->execute($saleIds);
        }
        
        // Delete all sales records
        $pdo->query("DELETE FROM sales");
        
        // Reset sold counts for all products
        $pdo->query("UPDATE products SET sold = 0");
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Daily sales reset successfully']);
        
    } catch(Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}
?>