<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $loginId = $_POST['loginId'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($loginId) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
        exit;
    }
    
    try {
        // Check if loginId is email or USN
        if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
            $stmt = $pdo->prepare("SELECT * FROM voter WHERE email = ?");
        } else {
            $stmt = $pdo->prepare("SELECT * FROM voter WHERE usn = ?");
        }
        
        $stmt->execute([$loginId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['voter_password'])) {
            $_SESSION['logged_in'] = true;
            $_SESSION['voter_id'] = $user['id'];
            $_SESSION['voter_name'] = $user['name'];
            $_SESSION['voter_email'] = $user['email'];
            $_SESSION['voter_usn'] = $user['usn'];
            $_SESSION['voter_department'] = $user['department'];
            $_SESSION['voter_phone'] = $user['phone'];
            
            echo json_encode([
                'success' => true, 
                'message' => 'Login successful',
                'redirect' => 'dashboard.php'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>