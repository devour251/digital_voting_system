<?php
header('Content-Type: text/html; charset=utf-8');

echo "<h2>Database Connection Test</h2>";

try {
    require_once 'db_config.php';
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test if voter table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'voter'");
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✅ 'voter' table exists</p>";
        
        // Count existing users
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM voter");
        $stmt->execute();
        $result = $stmt->fetch();
        echo "<p><strong>Total users in database:</strong> " . $result['count'] . "</p>";
        
        // Show some sample data if exists
        if ($result['count'] > 0) {
            $stmt = $conn->prepare("SELECT voter_id, voter_name, voter_email, usn, created_at FROM voter LIMIT 5");
            $stmt->execute();
            $users = $stmt->fetchAll();
            echo "<p><strong>Sample users:</strong></p>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>USN</th><th>Created</th></tr>";
            foreach ($users as $user) {
                echo "<tr>";
                echo "<td>" . $user['voter_id'] . "</td>";
                echo "<td>" . $user['voter_name'] . "</td>";
                echo "<td>" . $user['voter_email'] . "</td>";
                echo "<td>" . $user['usn'] . "</td>";
                echo "<td>" . $user['created_at'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "<p style='color: red;'>❌ 'voter' table does not exist</p>";
        echo "<p>Please run the database creation script first.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ol>";
echo "<li>If tables don't exist, run the SQL script in phpMyAdmin</li>";
echo "<li>Test registration with: <a href='register.php'>register.php</a></li>";
echo "<li>Test login with: <a href='user_login.php'>user_login.php</a></li>";
echo "</ol>";
?>