<?php
// Admin Session Verification Script
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Database connection
    $host = 'localhost';
    $dbname = 'uvce_voting';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['email'])) {
        echo json_encode([
            'valid' => false,
            'message' => 'Email is required'
        ]);
        exit;
    }
    
    $email = $input['email'];
    
    // Check if admin exists and is active
    $stmt = $pdo->prepare("SELECT admin_id, admin_email, admin_name FROM admin WHERE admin_email = ? LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo json_encode([
            'valid' => true,
            'message' => 'Session is valid',
            'admin' => [
                'id' => $admin['admin_id'],
                'email' => $admin['admin_email'],
                'name' => $admin['admin_name'] ?? 'Administrator'
            ]
        ]);
    } else {
        echo json_encode([
            'valid' => false,
            'message' => 'Admin session not found'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'valid' => false,
        'message' => 'Database connection failed'
    ]);
}
?>