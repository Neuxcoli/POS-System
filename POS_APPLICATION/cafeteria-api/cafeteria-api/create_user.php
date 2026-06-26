<?php
// Helper script to create new users with hashed passwords
// Run this script through your browser: http://localhost/cafeteria-api/create_user.php

header('Content-Type: text/html; charset=utf-8');

// Database configuration
$host = 'localhost';
$dbname = 'cafeteria_db';  // Change this to your database name
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newUsername = trim($_POST['username']);
    $newPassword = $_POST['password'];
    $newRole = $_POST['role'];
    
    if ($newUsername && $newPassword && $newRole) {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$newUsername]);
        
        if ($stmt->fetch()) {
            $message = "<div style='color: red; padding: 10px; background: #fee; border-radius: 5px;'>❌ Username already exists!</div>";
        } else {
            // Hash the password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            
            if ($stmt->execute([$newUsername, $hashedPassword, $newRole])) {
                $message = "<div style='color: green; padding: 10px; background: #efe; border-radius: 5px;'>✅ User created successfully!</div>";
            } else {
                $message = "<div style='color: red; padding: 10px; background: #fee; border-radius: 5px;'>❌ Error creating user</div>";
            }
        }
    } else {
        $message = "<div style='color: red; padding: 10px; background: #fee; border-radius: 5px;'>❌ All fields are required!</div>";
    }
}

// Get all existing users
$stmt = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create User - Cafeteria Kiosk</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #16a34a;
            border-bottom: 3px solid #16a34a;
            padding-bottom: 10px;
        }
        h2 {
            color: #374151;
            margin-top: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #374151;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e5e7eb;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }
        button {
            background: #16a34a;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        button:hover {
            background: #15803d;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #f9fafb;
            color: #374151;
            font-weight: bold;
        }
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .role-admin {
            background: #dbeafe;
            color: #1e40af;
        }
        .role-cashier {
            background: #dcfce7;
            color: #16a34a;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏪 Cafeteria Kiosk - User Management</h1>
        
        <?php echo $message; ?>
        
        <h2>Create New User</h2>
        <form method="POST">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required placeholder="Enter username">
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required placeholder="Enter password">
            </div>
            
            <div class="form-group">
                <label for="role">Role:</label>
                <select id="role" name="role" required>
                    <option value="cashier">Cashier</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <button type="submit">Create User</button>
        </form>
        
        <h2>Existing Users</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td>
                        <span class="role-badge role-<?php echo $user['role']; ?>">
                            <?php echo strtoupper($user['role']); ?>
                        </span>
                    </td>
                    <td><?php echo $user['created_at']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div style="margin-top: 30px; padding: 15px; background: #fef3c7; border-radius: 5px;">
            <strong>ℹ️ Default Users:</strong><br>
            Admin - username: <code>admin</code>, password: <code>admin123</code><br>
            Cashier - username: <code>cashier</code>, password: <code>cashier123</code>
        </div>
    </div>
</body>
</html>
