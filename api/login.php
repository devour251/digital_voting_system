<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || (!isset($input['loginId']) && !isset($input['email']))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email/USN and password are required']);
    exit;
}

$loginId = isset($input['loginId']) ? trim($input['loginId']) : trim($input['email']);
$password = $input['password'];

try {
    // Check if login is by email or USN
    $isEmail = filter_var($loginId, FILTER_VALIDATE_EMAIL);
    
    if ($isEmail) {
        $stmt = $pdo->prepare("SELECT * FROM voter WHERE voter_email = ? AND is_active = 1");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM voter WHERE usn = ? AND is_active = 1");
    }
    
    $stmt->execute([$loginId]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['voter_password'])) {
        // Login successful - return user data
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['voter_id'],
                'name' => $user['voter_name'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['voter_email'],
                'usn' => $user['usn'],
                'department' => $user['department'],
                'phone' => $user['voter_phone']
            ],
            'redirect' => 'dashboard.php'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email/USN or password'
        ]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>