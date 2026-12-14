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
    $firstName = sanitizeInput($input['firstName'] ?? '');
    $lastName = sanitizeInput($input['lastName'] ?? '');
    $email = sanitizeInput($input['email'] ?? '');
    $usn = strtoupper(sanitizeInput($input['usn'] ?? ''));
    $phone = sanitizeInput($input['phone'] ?? '');
    $department = sanitizeInput($input['department'] ?? '');
    $password = $input['password'] ?? '';
    $confirmPassword = $input['confirmPassword'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($firstName)) $errors[] = 'First name is required';
    if (empty($lastName)) $errors[] = 'Last name is required';
    if (empty($email) || !validateEmail($email)) $errors[] = 'Valid email is required';
    if (empty($usn) || !validateUSN($usn)) $errors[] = 'Valid USN (14 characters) is required';
    if (empty($phone) || !validatePhone($phone)) $errors[] = 'Valid 10-digit phone number is required';
    if (empty($department)) $errors[] = 'Department is required';
    if (empty($password) || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match';
    
    if (!empty($errors)) {
        sendJSONResponse(['success' => false, 'message' => implode(', ', $errors)], 400);
    }
    
    // Database connection
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        sendJSONResponse(['success' => false, 'message' => 'Database connection failed'], 500);
    }
    
    // Check if USN already exists
    if (checkUSNExists($pdo, $usn)) {
        sendJSONResponse(['success' => false, 'message' => 'USN already registered'], 409);
    }
    
    // Check if email already exists
    if (checkVoterEmailExists($pdo, $email)) {
        sendJSONResponse(['success' => false, 'message' => 'Email already registered'], 409);
    }
    
    // Create voter name
    $voterName = $firstName . ' ' . $lastName;
    
    // Hash password
    $hashedPassword = hashPassword($password);
    
    // Insert new voter
    $stmt = $pdo->prepare("
        INSERT INTO voter (voter_name, first_name, last_name, voter_email, usn, voter_phone, department, voter_password) 
        VALUES (:voter_name, :first_name, :last_name, :email, :usn, :phone, :department, :password)
    ");
    
    $stmt->bindParam(':voter_name', $voterName);
    $stmt->bindParam(':first_name', $firstName);
    $stmt->bindParam(':last_name', $lastName);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':usn', $usn);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':department', $department);
    $stmt->bindParam(':password', $hashedPassword);
    
    if ($stmt->execute()) {
        $voterId = $pdo->lastInsertId();
        
        sendJSONResponse([
            'success' => true, 
            'message' => 'Registration successful! You can now login.',
            'voter_id' => $voterId
        ], 201);
    } else {
        sendJSONResponse(['success' => false, 'message' => 'Registration failed'], 500);
    }
    
} catch (PDOException $e) {
    error_log("Signup error: " . $e->getMessage());
    sendJSONResponse(['success' => false, 'message' => 'Database error occurred'], 500);
} catch (Exception $e) {
    error_log("Signup error: " . $e->getMessage());
    sendJSONResponse(['success' => false, 'message' => 'An error occurred during registration'], 500);
}
?>