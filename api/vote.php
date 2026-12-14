<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['user_id']) || !isset($input['election_id']) || !isset($input['candidate_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID, Election ID, and Candidate ID are required']);
    exit;
}

$user_id = (int)$input['user_id'];
$election_id = (int)$input['election_id'];
$candidate_id = (int)$input['candidate_id'];

try {
    // Check if election exists and is ongoing
    $stmt = $pdo->prepare("SELECT * FROM election WHERE election_id = ? AND status = 'ongoing'");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch();
    
    if (!$election) {
        echo json_encode(['success' => false, 'message' => 'Election not found or not active']);
        exit;
    }
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT voter_id FROM voter WHERE voter_id = ? AND is_active = 1");
    $stmt->execute([$user_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Check if candidate exists for this election
    $stmt = $pdo->prepare("SELECT candidate_id FROM candidate WHERE candidate_id = ? AND election_id = ? AND is_active = 1");
    $stmt->execute([$candidate_id, $election_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Candidate not found for this election']);
        exit;
    }
    
    // Check if user has already voted in this election
    $stmt = $pdo->prepare("SELECT vote_id FROM votes WHERE voter_id = ? AND election_id = ?");
    $stmt->execute([$user_id, $election_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already voted in this election']);
        exit;
    }
    
    // Record the vote
    $stmt = $pdo->prepare("INSERT INTO votes (election_id, voter_id, candidate_id) VALUES (?, ?, ?)");
    $stmt->execute([$election_id, $user_id, $candidate_id]);
    
    // Update candidate vote count
    $stmt = $pdo->prepare("UPDATE candidate SET vote_count = vote_count + 1 WHERE candidate_id = ?");
    $stmt->execute([$candidate_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Vote recorded successfully! Thank you for participating.'
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>