<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
    exit;
}

try {
    require_once 'config.php';
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    if (!isset($input['name']) || !isset($input['usn']) || 
        !isset($input['email']) || !isset($input['message'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields: name, usn, email, message'
        ]);
        exit;
    }
    
    $name = trim($input['name']);
    $usn = trim(strtoupper($input['usn']));
    $email = trim(strtolower($input['email']));
    $message = trim($input['message']);
    $rating = isset($input['rating']) ? (int)$input['rating'] : null;
    $category = isset($input['category']) ? trim($input['category']) : 'general';
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid email format'
        ]);
        exit;
    }
    
    // Validate USN format (basic validation)
    if (!preg_match('/^[0-9][A-Z]{2}[0-9]{2}[A-Z]{2}[0-9]{3}$/', $usn)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid USN format. Expected format: 1UV21CS001'
        ]);
        exit;
    }
    
    // Check if voter exists
    $voterCheck = "SELECT id FROM voters WHERE usn = ? OR email = ?";
    $voterStmt = $conn->prepare($voterCheck);
    $voterStmt->bind_param('ss', $usn, $email);
    $voterStmt->execute();
    $voterResult = $voterStmt->get_result();
    
    if ($voterResult->num_rows === 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Student not found. Please ensure you are registered to vote.'
        ]);
        exit;
    }
    
    // Insert feedback
    $insertQuery = "INSERT INTO feedback (name, usn, email, message, rating, category, submitted_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bind_param('ssssiss', $name, $usn, $email, $message, $rating, $category);
    
    if ($insertStmt->execute()) {
        $feedbackId = $conn->insert_id;
        
        echo json_encode([
            'success' => true,
            'message' => 'Feedback submitted successfully. Thank you for your input!',
            'feedback_id' => $feedbackId
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to submit feedback: ' . $conn->error
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error submitting feedback: ' . $e->getMessage()
    ]);
}

$conn->close();
?>