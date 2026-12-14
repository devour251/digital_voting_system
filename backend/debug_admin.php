<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Admin Debug Script</h2>";

require_once 'db_config.php';

try {
    // Check database connection
    echo "✅ Database connected successfully<br>";
    
    // Check if admin table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'admin'");
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        echo "❌ Admin table doesn't exist. Creating it...<br>";
        
        // Create admin table
        $sql = "CREATE TABLE IF NOT EXISTS admin (
            admin_id INT AUTO_INCREMENT PRIMARY KEY,
            admin_name VARCHAR(100) NOT NULL,
            admin_email VARCHAR(100) UNIQUE NOT NULL,
            admin_password VARCHAR(255) NOT NULL,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        $conn->exec($sql);
        echo "✅ Admin table created<br>";
    } else {
        echo "✅ Admin table exists<br>";
    }
    
    // Check existing admins
    $stmt = $conn->prepare("SELECT admin_id, admin_name, admin_email, is_active FROM admin");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    echo "<h3>Current Admins in Database:</h3>";
    if (count($admins) > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Active</th></tr>";
        foreach ($admins as $admin) {
            echo "<tr>";
            echo "<td>" . $admin['admin_id'] . "</td>";
            echo "<td>" . $admin['admin_name'] . "</td>";
            echo "<td>" . $admin['admin_email'] . "</td>";
            echo "<td>" . ($admin['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No admins found. Creating default admin...<br>";
        
        // Create default admin
        $adminEmail = "admin@uvce.ac.in";
        $adminPassword = "admin123";
        $adminName = "UVCE Administrator";
        
        $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO admin (admin_name, admin_email, admin_password, is_active, created_at) VALUES (?, ?, ?, 1, NOW())");
        $result = $stmt->execute([$adminName, $adminEmail, $hashedPassword]);
        
        if ($result) {
            echo "✅ Default admin created successfully!<br>";
            echo "<strong>Credentials:</strong><br>";
            echo "Email: <code>$adminEmail</code><br>";
            echo "Password: <code>$adminPassword</code><br>";
        } else {
            echo "❌ Failed to create admin.<br>";
        }
    }
    
    // Test password verification for admin@uvce.ac.in
    echo "<h3>Password Verification Test:</h3>";
    $stmt = $conn->prepare("SELECT admin_password FROM admin WHERE admin_email = ? AND is_active = 1");
    $stmt->execute(['admin@uvce.ac.in']);
    $admin = $stmt->fetch();
    
    if ($admin) {
        $testPassword = 'admin123';
        $isValid = password_verify($testPassword, $admin['admin_password']);
        echo "Password verification for 'admin123': " . ($isValid ? "✅ VALID" : "❌ INVALID") . "<br>";
        
        if (!$isValid) {
            echo "Updating password hash...<br>";
            $newHash = password_hash($testPassword, PASSWORD_DEFAULT);
            $updateStmt = $conn->prepare("UPDATE admin SET admin_password = ? WHERE admin_email = ?");
            $updateStmt->execute([$newHash, 'admin@uvce.ac.in']);
            echo "✅ Password hash updated<br>";
        }
    } else {
        echo "❌ Admin with email admin@uvce.ac.in not found<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>