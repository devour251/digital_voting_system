<?php
// Session management for UVCE Voting System

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['voter_id']) && !empty($_SESSION['voter_id']);
}

// Function to get current user ID
function getCurrentUserId() {
    return $_SESSION['voter_id'] ?? null;
}

// Function to get current user data
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'voter_id' => $_SESSION['voter_id'] ?? null,
        'voter_name' => $_SESSION['voter_name'] ?? null,
        'voter_email' => $_SESSION['voter_email'] ?? null,
        'usn' => $_SESSION['usn'] ?? null,
        'department' => $_SESSION['department'] ?? null
    ];
}

// Function to set user session
function setUserSession($userData) {
    $_SESSION['voter_id'] = $userData['voter_id'];
    $_SESSION['voter_name'] = $userData['voter_name'];
    $_SESSION['voter_email'] = $userData['voter_email'];
    $_SESSION['usn'] = $userData['usn'];
    $_SESSION['department'] = $userData['department'];
}

// Function to destroy user session
function destroyUserSession() {
    session_unset();
    session_destroy();
}

// Function to require login (redirect if not logged in)
function requireLogin() {
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required',
            'redirect' => 'login.html'
        ]);
        exit;
    }
}

?>