<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br><br>";

// Test database connection
$host = '127.0.0.1';
$port = '3307';
$dbname = 'cafeteria_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connected successfully!<br><br>";
    
    // Check users table
    $stmt = $pdo->query("SELECT id, username, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Users in database:<br>";
    echo "<pre>";
    print_r($users);
    echo "</pre>";
    
} catch(PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage();
}
?>