<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$election_id = $_POST['election_id'] ?? '';
$candidate_id = $_POST['candidate_id'] ?? '';
$voter_id = $_SESSION['voter_id'];

if (empty($election_id) || empty($candidate_id)) {
    echo json_encode(['success' => false, 'message' => 'Election ID and Candidate ID required']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Check if election is ongoing
    $stmt = $pdo->prepare("SELECT * FROM election WHERE id = ? AND NOW() BETWEEN start_date AND end_date");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$election) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'message' => 'Election not found or not active']);
        exit;
    }
    
    // Check if user has already voted in this election
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vote WHERE voter_id = ? AND election_id = ?");
    $stmt->execute([$voter_id, $election_id]);
    $already_voted = $stmt->fetchColumn();
    
    if ($already_voted > 0) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'message' => 'You have already voted in this election']);
        exit;
    }
    
    // Check if candidate exists in this election
    $stmt = $pdo->prepare("SELECT * FROM candidate WHERE id = ? AND election_id = ?");
    $stmt->execute([$candidate_id, $election_id]);
    $candidate = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$candidate) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'message' => 'Invalid candidate']);
        exit;
    }
    
    // Insert vote
    $stmt = $pdo->prepare("INSERT INTO vote (voter_id, election_id, candidate_id, vote_time) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$voter_id, $election_id, $candidate_id]);
    
    // Update candidate vote count
    $stmt = $pdo->prepare("UPDATE candidate SET vote_count = vote_count + 1 WHERE id = ?");
    $stmt->execute([$candidate_id]);
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Vote cast successfully!',
        'candidate_name' => $candidate['name']
    ]);
    
} catch(PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>