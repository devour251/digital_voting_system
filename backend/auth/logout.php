<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    startSecureSession();
    
    // Check if user is logged in
    $currentUser = null;
    if (isVoterLoggedIn()) {
        $currentUser = ['type' => 'voter', 'id' => $_SESSION['voter_id']];
    } elseif (isAdminLoggedIn()) {
        $currentUser = ['type' => 'admin', 'id' => $_SESSION['admin_id']];
    }
    
    if (!$currentUser) {
        sendJSONResponse(['success' => false, 'message' => 'Not logged in'], 401);
    }
    
    // Log the logout activity
    $database = new Database();
    $pdo = $database->getConnection();
    
    if ($pdo) {
        logActivity($pdo, $currentUser['id'], $currentUser['type'], 'logout', 'User logged out');
    }
    
    // Perform logout
    logout();
    
    sendJSONResponse([
        'success' => true,
        'message' => 'Logged out successfully',
        'redirect' => '../index.html'
    ], 200);
    
} catch (Exception $e) {
    error_log("Logout error: " . $e->getMessage());
    sendJSONResponse(['success' => false, 'message' => 'An error occurred during logout'], 500);
}
?>