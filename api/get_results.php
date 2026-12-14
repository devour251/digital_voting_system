<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

if ($election_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Valid election ID is required']);
    exit;
}

try {
    // Check if election exists
    $stmt = $pdo->prepare("SELECT * FROM election WHERE election_id = ?");
    $stmt->execute([$election_id]);
    $election = $stmt->fetch();
    
    if (!$election) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Election not found']);
        exit;
    }
    
    // Get vote counts for each candidate
    $stmt = $pdo->prepare("
        SELECT 
            c.candidate_id,
            c.candidate_name,
            c.candidate_position,
            c.vote_count,
            ROUND((c.vote_count * 100.0 / NULLIF((SELECT SUM(vote_count) FROM candidate WHERE election_id = ?), 0)), 2) as percentage
        FROM candidate c
        WHERE c.election_id = ? AND c.is_active = 1
        ORDER BY c.vote_count DESC, c.candidate_name ASC
    ");
    
    $stmt->execute([$election_id, $election_id]);
    $results = $stmt->fetchAll();
    
    // Get total votes for this election
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_votes FROM votes WHERE election_id = ?");
    $stmt->execute([$election_id]);
    $total_votes = $stmt->fetch()['total_votes'];
    
    // Format results
    $formatted_results = [];
    foreach ($results as $result) {
        $vote_count = (int)$result['vote_count'];
        $percentage = $result['percentage'] ?: 0;
        
        $formatted_results[] = [
            'candidate_id' => (int)$result['candidate_id'],
            'candidate_name' => $result['candidate_name'],
            'position' => $result['candidate_position'] ?: '',
            'vote_count' => $vote_count,
            'percentage' => $percentage
        ];
    }
    
    echo json_encode([
        'success' => true,
        'election' => [
            'id' => (int)$election['election_id'],
            'title' => $election['election_name'],
            'status' => $election['status'],
            'end_date' => $election['end_date']
        ],
        'total_votes' => (int)$total_votes,
        'results' => $formatted_results
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>