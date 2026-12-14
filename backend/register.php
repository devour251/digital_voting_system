<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get input data (handle both JSON and form data)
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }
        
        // Extract and validate data
        $firstName = trim($input['firstName'] ?? '');
        $lastName = trim($input['lastName'] ?? '');
        $email = trim($input['email'] ?? '');
        $usn = strtoupper(trim($input['usn'] ?? ''));
        $phone = trim($input['phone'] ?? '');
        $department = trim($input['department'] ?? '');
        $password = $input['password'] ?? '';
        $confirmPassword = $input['confirmPassword'] ?? '';
        
        // Basic validation
        if (empty($firstName) || empty($lastName) || empty($email) || empty($usn) || empty($phone) || empty($department) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            exit;
        }
        
        if (strlen($usn) !== 14) {
            echo json_encode(['success' => false, 'message' => 'USN must be exactly 14 characters']);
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
        
        // Check if USN already exists
        $stmt = $conn->prepare("SELECT voter_id FROM voter WHERE usn = ?");
        $stmt->execute([$usn]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'USN already registered']);
            exit;
        }
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT voter_id FROM voter WHERE voter_email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
            exit;
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $fullName = $firstName . ' ' . $lastName;
        
        // Insert user into database
        $sql = "INSERT INTO voter (voter_name, first_name, last_name, voter_email, usn, voter_phone, department, voter_password, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
        
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([
            $fullName,
            $firstName,
            $lastName,
            $email,
            $usn,
            $phone,
            $department,
            $hashedPassword
        ]);
        
        if ($result) {
            $newUserId = $conn->lastInsertId();
            
            // Verify the insertion
            $verifyStmt = $conn->prepare("SELECT voter_id, voter_name, voter_email FROM voter WHERE voter_id = ?");
            $verifyStmt->execute([$newUserId]);
            $newUser = $verifyStmt->fetch();
            
            if ($newUser) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Registration successful! You can now login.',
                    'user_id' => $newUserId,
                    'inserted_user' => $newUser
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Registration failed - verification error']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Registration failed - database error']);
        }
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
}
?>