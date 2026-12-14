<?php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db_config.php';

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in']);
        exit;
    }
    
    $userId = $_SESSION['user_id'];
    
    // Get complete user profile data
    $stmt = $conn->prepare("SELECT voter_id, voter_name, first_name, last_name, voter_email, usn, voter_phone, department, created_at FROM voter WHERE voter_id = ? AND is_active = 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Return user profile data
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['voter_id'],
            'name' => $user['voter_name'],
            'firstName' => $user['first_name'],
            'lastName' => $user['last_name'],
            'email' => $user['voter_email'],
            'usn' => $user['usn'],
            'phone' => $user['voter_phone'],
            'department' => $user['department'],
            'memberSince' => date('F Y', strtotime($user['created_at']))
        ]
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>