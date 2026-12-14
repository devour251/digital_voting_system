<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['firstName']) || !isset($input['lastName']) || !isset($input['email']) || !isset($input['usn']) || !isset($input['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

$firstName = trim($input['firstName']);
$lastName = trim($input['lastName']);
$email = trim($input['email']);
$usn = trim(strtoupper($input['usn']));
$phone = isset($input['phone']) ? trim($input['phone']) : '';
$department = isset($input['department']) ? trim($input['department']) : '';
$password = $input['password'];

// Validate inputs
if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Validate USN format
if (!preg_match('/^[Uu]\d{2}[A-Za-z]{2}\d{2}[A-Za-z]\d{6}$/', $usn)) {
    echo json_encode(['success' => false, 'message' => 'Invalid USN format']);
    exit;
}

try {
    // Check if email or USN already exists
    $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE voter_email = ? OR usn = ?");
    $stmt->execute([$email, $usn]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email or USN already exists']);
        exit;
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $voter_name = $firstName . ' ' . $lastName;
    
    // Insert new user
    $stmt = $pdo->prepare("INSERT INTO voter (voter_name, first_name, last_name, voter_email, usn, voter_phone, department, voter_password, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute([$voter_name, $firstName, $lastName, $email, $usn, $phone, $department, $hashed_password]);
    
    $user_id = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! You can now login.',
        'user' => [
            'id' => $user_id,
            'name' => $voter_name,
            'email' => $email,
            'usn' => $usn,
            'department' => $department
        ],
        'redirect' => 'login.html'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>