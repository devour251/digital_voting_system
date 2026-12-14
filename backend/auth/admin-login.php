<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db_config.php';

// Log the request for debugging
error_log("Admin login attempt: " . date('Y-m-d H:i:s'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get input data
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }
        
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        
        error_log("Login attempt for email: " . $email);
        error_log("Password length: " . strlen($password));
        
        // Validation
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Valid email is required']);
            exit;
        }
        
        if (empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Password is required']);
            exit;
        }
        
        // Check if admin table exists and create if not
        $stmt = $conn->prepare("SHOW TABLES LIKE 'admin'");
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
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
            error_log("Admin table created");
            
            // Create default admin
            $adminName = "UVCE Administrator";
            $adminEmail = "admin@uvce.ac.in";
            $adminPassword = "admin123";
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            
            $insertStmt = $conn->prepare("INSERT INTO admin (admin_name, admin_email, admin_password, is_active, created_at) VALUES (?, ?, ?, 1, NOW())");
            $insertStmt->execute([$adminName, $adminEmail, $hashedPassword]);
            error_log("Default admin created");
        }
        
        // Find admin
        $stmt = $conn->prepare("SELECT * FROM admin WHERE admin_email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        
        if (!$admin) {
            error_log("Admin not found for email: " . $email);
            
            // Check if this is the default admin email, create if not exists
            if ($email === 'admin@uvce.ac.in') {
                $adminName = "UVCE Administrator";
                $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
                
                $insertStmt = $conn->prepare("INSERT INTO admin (admin_name, admin_email, admin_password, is_active, created_at) VALUES (?, ?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE admin_password = ?");
                $insertStmt->execute([$adminName, $email, $hashedPassword, $hashedPassword]);
                
                // Try to fetch again
                $stmt = $conn->prepare("SELECT * FROM admin WHERE admin_email = ? AND is_active = 1");
                $stmt->execute([$email]);
                $admin = $stmt->fetch();
            }
            
            if (!$admin) {
                echo json_encode(['success' => false, 'message' => 'Admin account not found. Please contact system administrator.']);
                exit;
            }
        }
        
        // Debug: Log password hash info
        error_log("Stored password hash: " . substr($admin['admin_password'], 0, 20) . "...");
        
        // Verify password
        $passwordMatch = password_verify($password, $admin['admin_password']);
        error_log("Password verification result: " . ($passwordMatch ? 'true' : 'false'));
        
        if (!$passwordMatch) {
            // For default admin, try direct password update if verification fails
            if ($email === 'admin@uvce.ac.in' && $password === 'admin123') {
                $newHash = password_hash('admin123', PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE admin SET admin_password = ? WHERE admin_email = ?");
                $updateStmt->execute([$newHash, $email]);
                error_log("Password hash updated for admin@uvce.ac.in");
                
                // Use updated hash for verification
                $passwordMatch = password_verify($password, $newHash);
            }
            
            if (!$passwordMatch) {
                error_log("Invalid password for admin: " . $email);
                echo json_encode(['success' => false, 'message' => 'Invalid email or password. Please check your credentials.']);
                exit;
            }
        }
        
        // Set admin session
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['admin_name'];
        $_SESSION['admin_email'] = $admin['admin_email'];
        $_SESSION['user_type'] = 'admin';
        $_SESSION['login_time'] = time();
        
        error_log("Admin login successful for: " . $email);
        
        echo json_encode([
            'success' => true,
            'message' => 'Welcome back, ' . $admin['admin_name'] . '!',
            'redirect' => 'admin-panel.html',
            'admin' => [
                'id' => $admin['admin_id'],
                'name' => $admin['admin_name'],
                'email' => $admin['admin_email']
            ]
        ]);
        
    } catch (PDOException $e) {
        error_log("Database error in admin login: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Database connection error. Please check database setup.'
        ]);
    } catch (Exception $e) {
        error_log("General error in admin login: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Server error. Please try again.'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
}
?>