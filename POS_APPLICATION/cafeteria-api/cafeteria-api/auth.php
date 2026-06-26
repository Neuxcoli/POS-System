<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

$conn = new mysqli('127.0.0.1:3307', 'root', '', 'cafeteria_db');

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Connection failed']));
}

$input = json_decode(file_get_contents('php://input'), true);
$username = $input['username'] ?? '';
$password = $input['password'] ?? '';

// SIMPLE CHECK - NO DATABASE
if ($username === 'admin' && $password === 'admin123') {
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => 1,
            'username' => 'admin',
            'role' => 'admin'
        ]
    ]);
    exit;
}

if ($username === 'cashier' && $password === 'cashier123') {
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => 2,
            'username' => 'cashier',
            'role' => 'cashier'
        ]
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
$conn->close();
?>