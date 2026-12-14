<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstName = $_POST['firstName'] ?? '';
    $lastName = $_POST['lastName'] ?? '';
    $email = $_POST['email'] ?? '';
    $usn = $_POST['usn'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $department = $_POST['department'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    
    // Validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($usn) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill all required fields']);
        exit;
    }
    
    if ($password !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    try {
        // Check if email or USN already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM voter WHERE email = ? OR usn = ?");
        $stmt->execute([$email, $usn]);
        $exists = $stmt->fetchColumn();
        
        if ($exists > 0) {
            echo json_encode(['success' => false, 'message' => 'Email or USN already registered']);
            exit;
        }
        
        // Create full name
        $fullName = $firstName . ' ' . $lastName;
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO voter (name, email, usn, phone, department, voter_password) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$fullName, $email, $usn, $phone, $department, $hashedPassword]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Registration successful! Please login.',
            'redirect' => 'login.html'
        ]);
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>