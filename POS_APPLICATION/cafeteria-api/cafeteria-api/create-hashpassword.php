<?php
echo "<h2>Password Hash Generator</h2>";

$passwords = [
    'admin' => 'admin123',
    'cashier' => 'cashier123',
    'testuser' => 'test123',
    'testuser2' => 'test123'
];

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Username</th><th>Password</th><th>Hash</th></tr>";

foreach ($passwords as $username => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "<tr>";
    echo "<td>$username</td>";
    echo "<td>$password</td>";
    echo "<td style='font-size:10px;'>$hash</td>";
    echo "</tr>";
}

echo "</table>";

echo "<br><h3>SQL Commands to Update:</h3>";
echo "<pre>";
foreach ($passwords as $username => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "UPDATE users SET password_hash = '$hash' WHERE username = '$username';\n";
}
echo "</pre>";

// Also test verification
echo "<br><h3>Test Verification:</h3>";
$testHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
echo "Testing hash: $testHash<br>";
echo "Password 'password123': " . (password_verify('password123', $testHash) ? '✅ MATCH' : '❌ NO MATCH') . "<br>";
echo "Password 'admin123': " . (password_verify('admin123', $testHash) ? '✅ MATCH' : '❌ NO MATCH') . "<br>";
echo "Password 'test123': " . (password_verify('test123', $testHash) ? '✅ MATCH' : '❌ NO MATCH') . "<br>";
?>