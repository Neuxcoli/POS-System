<?php
require_once 'config.php';

$type = $_GET['type'] ?? '';

if ($type == 'login') {
    $result = $conn->query("SELECT * FROM login_logs ORDER BY login_time DESC LIMIT 100");
} elseif ($type == 'product') {
    $result = $conn->query("SELECT * FROM product_logs ORDER BY log_time DESC LIMIT 100");
}

$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

echo json_encode(['success' => true, 'data' => $logs]);
?>