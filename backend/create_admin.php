<?php
require_once 'db_config.php';

try {
    // Check if admin table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'admin'");
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        echo "❌ Admin table doesn't exist. Please run the database creation script first.<br>";
        exit;
    }
    
    // Check if admin already exists
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admin");
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "<h3>✅ Admin already exists in database</h3>";
        
        // Show existing admin credentials
        $stmt = $conn->prepare("SELECT admin_id, admin_name, admin_email FROM admin WHERE is_active = 1");
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th></tr>";
        foreach ($admins as $admin) {
            echo "<tr>";
            echo "<td>" . $admin['admin_id'] . "</td>";
            echo "<td>" . $admin['admin_name'] . "</td>";
            echo "<td>" . $admin['admin_email'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<p><strong>Use these credentials for admin login:</strong></p>";
        echo "<ul>";
        foreach ($admins as $admin) {
            echo "<li>Email: <code>" . $admin['admin_email'] . "</code></li>";
        }
        echo "</ul>";
        echo "<p><em>Default password: <code>admin123</code></em></p>";
        
    } else {
        // Create default admin
        $adminEmail = "admin@uvce.ac.in";
        $adminPassword = "admin123";
        $adminName = "UVCE Administrator";
        
        $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO admin (admin_name, admin_email, admin_password, is_active, created_at) VALUES (?, ?, ?, 1, NOW())");
        $result = $stmt->execute([$adminName, $adminEmail, $hashedPassword]);
        
        if ($result) {
            echo "<h3>✅ Admin created successfully!</h3>";
            echo "<p><strong>Admin Login Credentials:</strong></p>";
            echo "<ul>";
            echo "<li>Email: <code>$adminEmail</code></li>";
            echo "<li>Password: <code>$adminPassword</code></li>";
            echo "</ul>";
            echo "<p>You can now use these credentials to login as admin.</p>";
        } else {
            echo "❌ Failed to create admin.";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>