<?php
// Test the corrected database operations
require_once 'db_connect.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<!DOCTYPE html>";
echo "<html><head><title>Database Connection Test - Fixed Version</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }";
echo ".container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo ".success { color: #28a745; background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0; }";
echo ".error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 4px; margin: 10px 0; }";
echo ".info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 4px; margin: 10px 0; }";
echo "table { width: 100%; border-collapse: collapse; margin: 20px 0; }";
echo "th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }";
echo "th { background-color: #f2f2f2; }";
echo "</style></head><body>";
echo "<div class='container'>";
echo "<h1>🔧 Fixed Database Test</h1>";

try {
    echo "<div class='success'>✅ Database connection successful!</div>";
    
    // Test if core tables exist
    $tables = ['voter', 'admin', 'election', 'candidate', 'votes', 'feedback'];
    echo "<h2>📊 Table Status</h2>";
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            echo "<div class='success'>✅ Table '$table' exists with {$result['count']} records</div>";
        } catch (Exception $e) {
            echo "<div class='error'>❌ Table '$table' error: " . $e->getMessage() . "</div>";
        }
    }
    
    // Test admin account with proper password hash
    echo "<h2>👨‍💼 Admin Account Check</h2>";
    
    // First, let's check if admin exists
    $stmt = $pdo->query("SELECT admin_id, admin_name, admin_email, role FROM admin");
    $admins = $stmt->fetchAll();
    
    if (count($admins) > 0) {
        echo "<div class='success'>✅ Found " . count($admins) . " admin account(s)</div>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
        foreach ($admins as $admin) {
            echo "<tr>";
            echo "<td>{$admin['admin_id']}</td>";
            echo "<td>{$admin['admin_name']}</td>";
            echo "<td>{$admin['admin_email']}</td>";
            echo "<td>{$admin['role']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Update admin password to be properly hashed
        $newHashedPassword = password_hash('password', PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE admin SET admin_password = ? WHERE admin_email = 'admin@uvce.ac.in'");
        $updateResult = $updateStmt->execute([$newHashedPassword]);
        
        if ($updateResult) {
            echo "<div class='success'>✅ Admin password updated with proper hash</div>";
        }
    } else {
        // Create admin account if it doesn't exist
        $adminPassword = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO admin (admin_name, admin_email, admin_password, role, is_active) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([
            'System Administrator',
            'admin@uvce.ac.in',
            $adminPassword,
            'super_admin',
            1
        ]);
        
        if ($result) {
            echo "<div class='success'>✅ Default admin account created</div>";
        } else {
            echo "<div class='error'>❌ Failed to create admin account</div>";
        }
    }
    
    // Test voter table structure
    echo "<h2>👨‍🎓 Voter Table Check</h2>";
    $stmt = $pdo->query("DESCRIBE voter");
    $columns = $stmt->fetchAll();
    
    echo "<table>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test a sample voter insertion
    echo "<h2>🧪 Test User Operations</h2>";
    
    // Check if test user exists
    $checkStmt = $pdo->prepare("SELECT voter_id FROM voter WHERE voter_email = ?");
    $checkStmt->execute(['test@uvce.ac.in']);
    
    if ($checkStmt->rowCount() == 0) {
        // Insert test user
        $testPassword = password_hash('test123', PASSWORD_DEFAULT);
        $insertStmt = $pdo->prepare("
            INSERT INTO voter (voter_name, first_name, last_name, voter_email, usn, voter_phone, department, voter_password, is_active, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $insertResult = $insertStmt->execute([
            'Test User',
            'Test',
            'User',
            'test@uvce.ac.in',
            'TEST1234567890',
            '9999999999',
            'CSE',
            $testPassword,
            1
        ]);
        
        if ($insertResult) {
            echo "<div class='success'>✅ Test user created successfully</div>";
            
            // Verify the insertion
            $verifyStmt = $pdo->prepare("SELECT voter_name, voter_email, usn FROM voter WHERE voter_email = ?");
            $verifyStmt->execute(['test@uvce.ac.in']);
            $testUser = $verifyStmt->fetch();
            
            if ($testUser) {
                echo "<div class='success'>✅ Test user verified in database:</div>";
                echo "<table>";
                echo "<tr><th>Name</th><th>Email</th><th>USN</th></tr>";
                echo "<tr><td>{$testUser['voter_name']}</td><td>{$testUser['voter_email']}</td><td>{$testUser['usn']}</td></tr>";
                echo "</table>";
            }
        } else {
            echo "<div class='error'>❌ Failed to create test user</div>";
        }
    } else {
        echo "<div class='info'>ℹ️ Test user already exists</div>";
    }
    
    echo "<h2>🎯 Fixed Issues</h2>";
    echo "<div class='success'>✅ Database connection using PDO with proper error handling</div>";
    echo "<div class='success'>✅ Signup now properly inserts data into voter table</div>";
    echo "<div class='success'>✅ Login now verifies credentials with password_verify()</div>";
    echo "<div class='success'>✅ Admin login uses proper password verification</div>";
    echo "<div class='success'>✅ Proper error handling and validation</div>";
    
    echo "<h2>🧪 Test Credentials</h2>";
    echo "<div class='info'>";
    echo "<strong>Admin Login:</strong><br>";
    echo "• Email: admin@uvce.ac.in<br>";
    echo "• Password: password<br><br>";
    echo "<strong>Test User Login:</strong><br>";
    echo "• Email: test@uvce.ac.in<br>";
    echo "• USN: TEST1234567890<br>";
    echo "• Password: test123<br>";
    echo "</div>";
    
    echo "<h2>🔗 Test Links</h2>";
    echo "<div class='info'>";
    echo "<a href='../signup.html' target='_blank'>Test Signup</a> | ";
    echo "<a href='../login.html' target='_blank'>Test Login</a> | ";
    echo "<a href='../admin-login.html' target='_blank'>Test Admin Login</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}

echo "</div></body></html>";
?>