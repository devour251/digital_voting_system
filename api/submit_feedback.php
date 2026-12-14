<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Submit feedback
    $feedbackType = $_POST['feedbackType'] ?? '';
    $feedbackText = $_POST['feedbackText'] ?? '';
    $voter_id = $_SESSION['voter_id'];
    
    if (empty($feedbackType) || empty($feedbackText)) {
        echo json_encode(['success' => false, 'message' => 'Please fill all fields']);
        exit;
    }
    
    try {
        // Create feedback table if it doesn't exist
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS feedback (
                id INT AUTO_INCREMENT PRIMARY KEY,
                voter_id INT NOT NULL,
                feedback_type VARCHAR(50) NOT NULL,
                feedback_text TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (voter_id) REFERENCES voter(id)
            )
        ");
        
        // Insert feedback
        $stmt = $pdo->prepare("INSERT INTO feedback (voter_id, feedback_type, feedback_text) VALUES (?, ?, ?)");
        $stmt->execute([$voter_id, $feedbackType, $feedbackText]);
        
        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully!']);
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>