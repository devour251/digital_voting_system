<?php
// Common functions for the voting system

// Sanitize input data
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validate email format
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate USN format (should be 14 characters)
function validateUSN($usn) {
    return preg_match('/^[A-Z0-9]{14}$/', strtoupper($usn));
}

// Validate phone number
function validatePhone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generate secure token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Check if USN exists
function checkUSNExists($pdo, $usn) {
    $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE usn = :usn");
    $stmt->bindParam(':usn', $usn);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}

// Check if voter email exists
function checkVoterEmailExists($pdo, $email) {
    $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE voter_email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}

// Check if admin email exists
function checkAdminEmailExists($pdo, $email) {
    $stmt = $pdo->prepare("SELECT admin_id FROM admin WHERE admin_email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}

// Get voter by email or USN
function getVoterByLogin($pdo, $login) {
    $stmt = $pdo->prepare("SELECT * FROM voter WHERE voter_email = :login OR usn = :login");
    $stmt->bindParam(':login', $login);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get admin by email
function getAdminByEmail($pdo, $email) {
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE admin_email = :email AND is_active = TRUE");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Update admin last login
function updateAdminLastLogin($pdo, $admin_id) {
    $stmt = $pdo->prepare("UPDATE admin SET last_login = CURRENT_TIMESTAMP WHERE admin_id = :admin_id");
    $stmt->bindParam(':admin_id', $admin_id);
    return $stmt->execute();
}

// Start session securely
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

// Check if voter is logged in
function isVoterLoggedIn() {
    return isset($_SESSION['voter_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'voter';
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

// Redirect if not logged in (voter)
function requireVoterLogin() {
    if (!isVoterLoggedIn()) {
        header('Location: ../login.html');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: ../admin-login.html');
        exit();
    }
}

// Logout user/admin
function logout() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    session_unset();
    session_destroy();
    
    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
}

// Send JSON response
function sendJSONResponse($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Get election results with JOIN query
function getElectionResults($pdo, $election_id = null) {
    $sql = "SELECT * FROM election_results_view";
    $params = [];
    
    if ($election_id) {
        $sql .= " WHERE election_id = :election_id";
        $params[':election_id'] = $election_id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get candidate performance with JOIN query
function getCandidatePerformance($pdo, $election_id = null) {
    $sql = "SELECT * FROM candidate_performance_view";
    $params = [];
    
    if ($election_id) {
        $sql .= " WHERE election_id = (SELECT election_id FROM election WHERE election_id = :election_id)";
        $params[':election_id'] = $election_id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get department participation statistics
function getDepartmentParticipation($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM department_participation_view");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get system statistics with aggregate functions
function getSystemStats($pdo) {
    $stats = [];
    
    // Total voters
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_voters FROM voter WHERE is_active = TRUE");
    $stmt->execute();
    $stats['total_voters'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_voters'];
    
    // Active elections
    $stmt = $pdo->prepare("SELECT COUNT(*) as active_elections FROM election WHERE status = 'ongoing'");
    $stmt->execute();
    $stats['active_elections'] = $stmt->fetch(PDO::FETCH_ASSOC)['active_elections'];
    
    // Total votes cast
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_votes FROM votes");
    $stmt->execute();
    $stats['total_votes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_votes'];
    
    // Average feedback rating
    $stmt = $pdo->prepare("SELECT AVG(feedback_rating) as avg_rating FROM feedback WHERE feedback_rating IS NOT NULL");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['avg_feedback_rating'] = $result['avg_rating'] ? round($result['avg_rating'], 2) : 0;
    
    // Voter turnout percentage
    if ($stats['total_voters'] > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT voter_id) as voters_participated FROM votes");
        $stmt->execute();
        $voters_participated = $stmt->fetch(PDO::FETCH_ASSOC)['voters_participated'];
        $stats['voter_turnout'] = round(($voters_participated / $stats['total_voters']) * 100, 2);
    } else {
        $stats['voter_turnout'] = 0;
    }
    
    return $stats;
}

// Get feedback summary with JOIN query
function getFeedbackSummary($pdo, $limit = 50) {
    $stmt = $pdo->prepare("SELECT * FROM feedback_summary_view LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Log activity (for audit trail)
function logActivity($pdo, $user_id, $user_type, $action, $details = null) {
    try {
        // Create activity_log table if it doesn't exist
        $create_table = "
            CREATE TABLE IF NOT EXISTS activity_log (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                user_type ENUM('voter', 'admin') NOT NULL,
                action VARCHAR(100) NOT NULL,
                details TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user (user_id, user_type),
                INDEX idx_action (action)
            )
        ";
        $pdo->exec($create_table);
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, user_type, action, details) 
            VALUES (:user_id, :user_type, :action, :details)
        ");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':user_type', $user_type);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        $stmt->execute();
    } catch (Exception $e) {
        // Log error but don't break the main functionality
        error_log("Activity logging failed: " . $e->getMessage());
    }
}

// Verify session and get current user info
function getCurrentUser($pdo) {
    startSecureSession();
    
    if (isVoterLoggedIn()) {
        $stmt = $pdo->prepare("SELECT * FROM voter WHERE voter_id = :voter_id AND is_active = TRUE");
        $stmt->bindParam(':voter_id', $_SESSION['voter_id']);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $user['user_type'] = 'voter';
            return $user;
        }
    } elseif (isAdminLoggedIn()) {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE admin_id = :admin_id AND is_active = TRUE");
        $stmt->bindParam(':admin_id', $_SESSION['admin_id']);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $user['user_type'] = 'admin';
            return $user;
        }
    }
    
    return null;
}
?>