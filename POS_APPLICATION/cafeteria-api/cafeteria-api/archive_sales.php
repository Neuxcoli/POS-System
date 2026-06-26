<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';

// Auto-create table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS archived_sales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            date DATE NOT NULL,
            total_sales DECIMAL(10,2) NOT NULL DEFAULT 0,
            transaction_count INT NOT NULL DEFAULT 0,
            top_selling LONGTEXT,
            transactions LONGTEXT,
            archived_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Table error: ' . $e->getMessage()]);
    exit();
}

// ── GET: Fetch all archives ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM archived_sales ORDER BY date DESC, archived_at DESC");
        $archives = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'archives' => $archives]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// ── POST: Save a new archive ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['date'], $input['total_sales'], $input['transaction_count'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit();
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO archived_sales 
                (date, total_sales, transaction_count, top_selling, transactions)
            VALUES 
                (:date, :total_sales, :transaction_count, :top_selling, :transactions)
        ");

        $stmt->execute([
            ':date'              => $input['date'],
            ':total_sales'       => floatval($input['total_sales']),
            ':transaction_count' => intval($input['transaction_count']),
            ':top_selling'       => $input['top_selling'] ?? '[]',
            ':transactions'      => $input['transactions'] ?? '[]',
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Archive saved successfully',
            'id'      => $pdo->lastInsertId(),
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Method not allowed']);