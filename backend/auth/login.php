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
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        sendJSONResponse(['success' => false, 'message' => 'Invalid JSON data'], 400);
    }
    
    // Sanitize inputs
    $login = sanitizeInput($input['login'] ?? ''); // Can be email or USN
    $password = $input['password'] ?? '';
    
    // Validation
    if (empty($login)) {
        sendJSONResponse(['success' => false, 'message' => 'Email or USN is required'], 400);
    }
    
    if (empty($password)) {
        sendJSONResponse(['success' => false, 'message' => 'Password is required'], 400);
    }
    
    // Database connection
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        sendJSONResponse(['success' => false, 'message' => 'Database connection failed'], 500);
    }
    
    // Get voter by email or USN
    $voter = getVoterByLogin($pdo, $login);
    
    if (!$voter) {
        sendJSONResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
    }
    
    // Check if voter is active
    if (!$voter['is_active']) {
        sendJSONResponse(['success' => false, 'message' => 'Account is deactivated'], 403);
    }
    
    // Verify password
    if (!verifyPassword($password, $voter['voter_password'])) {
        sendJSONResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
    }
    
    // Start secure session
    startSecureSession();
    
    // Set session variables
    $_SESSION['voter_id'] = $voter['voter_id'];
    $_SESSION['voter_name'] = $voter['voter_name'];
    $_SESSION['voter_email'] = $voter['voter_email'];
    $_SESSION['usn'] = $voter['usn'];
    $_SESSION['department'] = $voter['department'];
    $_SESSION['user_type'] = 'voter';
    $_SESSION['login_time'] = time();
    
    // Return success response
    sendJSONResponse([
        'success' => true,
        'message' => 'Login successful',
        'redirect' => '../dashboard.html',
        'voter' => [
            'voter_id' => $voter['voter_id'],
            'voter_name' => $voter['voter_name'],
            'voter_email' => $voter['voter_email'],
            'usn' => $voter['usn'],
            'department' => $voter['department']
        ]
    ], 200);
    
} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    sendJSONResponse(['success' => false, 'message' => 'Database error occurred'], 500);
} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    sendJSONResponse(['success' => false, 'message' => 'An error occurred during login'], 500);
}
?>