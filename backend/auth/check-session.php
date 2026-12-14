<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSONResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    startSecureSession();
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        sendJSONResponse(['success' => false, 'message' => 'Database connection failed'], 500);
    }
    
    $currentUser = getCurrentUser($pdo);
    
    if ($currentUser) {
        // User is logged in
        if ($currentUser['user_type'] === 'voter') {
            sendJSONResponse([
                'success' => true,
                'logged_in' => true,
                'user_type' => 'voter',
                'user' => [
                    'voter_id' => $currentUser['voter_id'],
                    'voter_name' => $currentUser['voter_name'],
                    'voter_email' => $currentUser['voter_email'],
                    'usn' => $currentUser['usn'],
                    'department' => $currentUser['department']
                ]
            ], 200);
        } else {
            sendJSONResponse([
                'success' => true,
                'logged_in' => true,
                'user_type' => 'admin',
                'user' => [
                    'admin_id' => $currentUser['admin_id'],
                    'admin_name' => $currentUser['admin_name'],
                    'admin_email' => $currentUser['admin_email'],
                    'role' => $currentUser['role']
                ]
            ], 200);
        }
    } else {
        // User is not logged in
        sendJSONResponse([
            'success' => true,
            'logged_in' => false,
            'user_type' => null
        ], 200);
    }
    
} catch (Exception $e) {
    error_log("Session check error: " . $e->getMessage());
    sendJSONResponse(['success' => false, 'message' => 'Session check failed'], 500);
}
?>