<?php
// User session management utilities
session_start();

// Check if user is logged in
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
}

// Get current user ID
function getCurrentUserId() {
    return isUserLoggedIn() ? $_SESSION['user_id'] : null;
}

// Get current user details from session
function getCurrentUserDetails() {
    if (!isUserLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'usn' => $_SESSION['user_usn'] ?? null,
        'name' => $_SESSION['user_name'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'department' => $_SESSION['user_department'] ?? null,
        'year' => $_SESSION['user_year'] ?? null
    ];
}

// Require user login - redirect if not logged in
function requireUserLogin($redirectUrl = 'login.html') {
    if (!isUserLoggedIn()) {
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Please log in to continue',
                'redirect' => $redirectUrl
            ]);
            exit;
        } else {
            header("Location: $redirectUrl");
            exit;
        }
    }
}

// Check if request is AJAX
function isAjaxRequest() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// Set user session after successful login
function setUserSession($userData) {
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['user_type'] = 'user';
    $_SESSION['user_usn'] = $userData['usn'];
    $_SESSION['user_name'] = $userData['name'];
    $_SESSION['user_email'] = $userData['email'];
    $_SESSION['user_department'] = $userData['department'];
    $_SESSION['user_year'] = $userData['year'];
    $_SESSION['login_time'] = time();
}

// Clear user session (logout)
function clearUserSession() {
    $sessionKeys = [
        'user_id', 'user_type', 'user_usn', 'user_name', 
        'user_email', 'user_department', 'user_year', 'login_time'
    ];
    
    foreach ($sessionKeys as $key) {
        unset($_SESSION[$key]);
    }
}

// Check session timeout (optional)
function checkSessionTimeout($timeoutMinutes = 120) {
    if (isset($_SESSION['login_time'])) {
        $sessionAge = time() - $_SESSION['login_time'];
        $timeoutSeconds = $timeoutMinutes * 60;
        
        if ($sessionAge > $timeoutSeconds) {
            clearUserSession();
            return false; // Session expired
        }
    }
    return true; // Session valid
}

// Validate user session and return standardized response
function validateUserSession() {
    if (!isUserLoggedIn()) {
        return [
            'valid' => false,
            'message' => 'Please log in to continue',
            'redirect' => 'login.html'
        ];
    }
    
    if (!checkSessionTimeout()) {
        return [
            'valid' => false,
            'message' => 'Session expired. Please log in again',
            'redirect' => 'login.html'
        ];
    }
    
    return [
        'valid' => true,
        'user' => getCurrentUserDetails()
    ];
}

// Generate CSRF token for form security
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Log user activity (optional)
function logUserActivity($action, $details = null) {
    if (!isUserLoggedIn()) {
        return false;
    }
    
    $logEntry = [
        'user_id' => getCurrentUserId(),
        'action' => $action,
        'details' => $details,
        'timestamp' => date('Y-m-d H:i:s'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    // You can extend this to log to database or file
    error_log("User Activity: " . json_encode($logEntry));
    
    return true;
}
?>