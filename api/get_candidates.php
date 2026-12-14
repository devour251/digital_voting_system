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
    
    // Get candidates for this election
    $stmt = $pdo->prepare("
        SELECT 
            candidate_id as id,
            candidate_name as name,
            candidate_position as position,
            manifesto
        FROM candidate 
        WHERE election_id = ? AND is_active = 1
        ORDER BY candidate_name ASC
    ");
    
    $stmt->execute([$election_id]);
    $candidates = $stmt->fetchAll();
    
    // Format candidates data
    $formatted_candidates = [];
    foreach ($candidates as $candidate) {
        $formatted_candidates[] = [
            'id' => (int)$candidate['id'],
            'name' => $candidate['name'],
            'position' => $candidate['position'] ?: '',
            'manifesto' => $candidate['manifesto'] ?: 'No manifesto provided'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'election' => [
            'id' => (int)$election['election_id'],
            'title' => $election['election_name'],
            'description' => $election['description'] ?: 'No description available',
            'start_date' => $election['start_date'],
            'end_date' => $election['end_date'],
            'status' => $election['status']
        ],
        'candidates' => $formatted_candidates
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>