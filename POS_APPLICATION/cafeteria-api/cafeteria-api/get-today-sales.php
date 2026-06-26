<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

$host = '127.0.0.1';
$port = '3307';
$dbname = 'cafeteria_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $today = date('Y-m-d');
    
    // Get today's total sales
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders,
            COALESCE(SUM(total_amount), 0) as total_sales
        FROM orders 
        WHERE DATE(created_at) = ?
    ");
    $stmt->execute([$today]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent transactions
    $stmt = $pdo->prepare("
        SELECT 
            o.order_id,
            o.total_amount,
            o.created_at,
            GROUP_CONCAT(
                CONCAT(oi.product_name, ' x', oi.quantity) 
                SEPARATOR ', '
            ) as items
        FROM orders o
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        WHERE DATE(o.created_at) = ?
        GROUP BY o.order_id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$today]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get top selling products today
    $stmt = $pdo->prepare("
        SELECT 
            oi.product_name,
            SUM(oi.quantity) as total_sold,
            SUM(oi.quantity * oi.price) as revenue
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE DATE(o.created_at) = ?
        GROUP BY oi.product_name
        ORDER BY total_sold DESC
        LIMIT 5
    ");
    $stmt->execute([$today]);
    $topSelling = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'totalOrders' => (int)$summary['total_orders'],
        'totalSales' => (float)$summary['total_sales'],
        'transactions' => $transactions,
        'topSelling' => $topSelling
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>