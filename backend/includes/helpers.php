<?php
// API response helper functions

// Send JSON response
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Send success response
function sendSuccess($message, $data = null) {
    $response = ['success' => true, 'message' => $message];
    if ($data !== null) {
        $response['data'] = $data;
    }
    sendResponse($response);
}

// Send error response
function sendError($message, $statusCode = 400, $errors = null) {
    $response = ['success' => false, 'message' => $message];
    if ($errors !== null) {
        $response['errors'] = $errors;
    }
    sendResponse($response, $statusCode);
}

// Validate required fields
function validateRequired($data, $required) {
    $missing = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $missing[] = $field;
        }
    }
    return $missing;
}

// Sanitize input data
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate USN format
function isValidUSN($usn) {
    return preg_match('/^[A-Z0-9]{14}$/', $usn);
}

// Validate phone number
function isValidPhone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}

// Format date for display
function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

// Calculate time remaining
function getTimeRemaining($endDate) {
    $now = time();
    $end = strtotime($endDate);
    $diff = $end - $now;
    
    if ($diff <= 0) {
        return 'Ended';
    }
    
    $days = floor($diff / (60 * 60 * 24));
    $hours = floor(($diff % (60 * 60 * 24)) / (60 * 60));
    
    if ($days > 0) {
        return "$days days remaining";
    } elseif ($hours > 0) {
        return "$hours hours remaining";
    } else {
        return "Less than 1 hour remaining";
    }
}

// Log activity (for audit trail)
function logActivity($userId, $action, $details = null) {
    // Implementation depends on your logging requirements
    error_log("User $userId: $action" . ($details ? " - $details" : ""));
}

// Check if election is active
function isElectionActive($startDate, $endDate) {
    $now = date('Y-m-d H:i:s');
    return $startDate <= $now && $endDate >= $now;
}

// Get election status
function getElectionStatus($startDate, $endDate, $status = null) {
    $now = date('Y-m-d H:i:s');
    
    if ($status === 'completed') {
        return 'completed';
    }
    
    if ($now < $startDate) {
        return 'upcoming';
    } elseif ($now >= $startDate && $now <= $endDate) {
        return 'ongoing';
    } else {
        return 'completed';
    }
}

// Rate limiting (basic implementation)
function checkRateLimit($identifier, $maxRequests = 60, $timeWindow = 60) {
    $file = sys_get_temp_dir() . '/rate_limit_' . md5($identifier);
    $now = time();
    
    if (file_exists($file)) {
        $data = json_decode(file_get_contents($file), true);
        
        // Clean old entries
        $data = array_filter($data, function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        });
        
        if (count($data) >= $maxRequests) {
            return false; // Rate limit exceeded
        }
    } else {
        $data = [];
    }
    
    $data[] = $now;
    file_put_contents($file, json_encode($data));
    
    return true; // Within rate limit
}

// Generate secure token
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

// Verify CSRF token (if implementing CSRF protection)
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Generate CSRF token
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateSecureToken();
    }
    return $_SESSION['csrf_token'];
}
?>