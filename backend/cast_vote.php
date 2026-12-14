<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Check if required data is provided
if (!isset($_POST['election_id']) || !isset($_POST['candidate_id'])) {
    echo json_encode(['success' => false, 'message' => 'Election ID and Candidate ID are required']);
    exit;
}

$election_id = $_POST['election_id'];
$candidate_id = $_POST['candidate_id'];
$voter_id = $_SESSION['voter_id'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "uvce_voting_system";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Start transaction
    $conn->beginTransaction();
    
    // Check if user has already voted in this election
    $stmt = $conn->prepare("SELECT COUNT(*) FROM vote WHERE voter_id = ? AND election_id = ?");
    $stmt->execute([$voter_id, $election_id]);
    $already_voted = $stmt->fetchColumn();
    
    if ($already_voted > 0) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'You have already voted in this election']);
        exit;
    }
    
    // Check if election is ongoing
    $stmt = $conn->prepare("SELECT COUNT(*) FROM election WHERE id = ? AND NOW() BETWEEN start_date AND end_date");
    $stmt->execute([$election_id]);
    $is_ongoing = $stmt->fetchColumn();
    
    if ($is_ongoing == 0) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'This election is not currently active']);
        exit;
    }
    
    // Insert vote
    $stmt = $conn->prepare("INSERT INTO vote (voter_id, election_id, candidate_id, vote_time) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$voter_id, $election_id, $candidate_id]);
    
    // Update candidate vote count
    $stmt = $conn->prepare("UPDATE candidate SET vote_count = vote_count + 1 WHERE id = ?");
    $stmt->execute([$candidate_id]);
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Vote cast successfully']);
    
} catch(PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollback();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn = null;
?>