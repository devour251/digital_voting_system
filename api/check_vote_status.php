<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

if ($user_id <= 0 || $election_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Valid user ID and election ID are required']);
    exit;
}

try {
    // Check if user has voted in this election
    $stmt = $pdo->prepare("SELECT candidate_id FROM votes WHERE voter_id = ? AND election_id = ?");
    $stmt->execute([$user_id, $election_id]);
    $vote = $stmt->fetch();
    
    if ($vote) {
        // Get candidate name
        $stmt = $pdo->prepare("SELECT candidate_name FROM candidate WHERE candidate_id = ?");
        $stmt->execute([$vote['candidate_id']]);
        $candidate = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'has_voted' => true,
            'voted_for' => [
                'candidate_id' => (int)$vote['candidate_id'],
                'candidate_name' => $candidate ? $candidate['candidate_name'] : 'Unknown'
            ]
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'has_voted' => false
        ]);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>