<?php
// Admin Logout Script
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Here you could add additional logout logic if needed
    // For example, logging the logout action, invalidating server-side sessions, etc.
    
    // For now, we'll just return a success response
    // The actual session clearing is handled on the frontend
    
    echo json_encode([
        'success' => true,
        'message' => 'Admin logged out successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Logout failed'
    ]);
}
?>