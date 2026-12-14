<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    // Get completed elections with results
    $stmt = $pdo->prepare("
        SELECT id, title, description, start_date, end_date
        FROM election 
        WHERE end_date < NOW()
        ORDER BY end_date DESC
    ");
    $stmt->execute();
    $elections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $results = [];
    
    foreach ($elections as $election) {
        // Get candidates with vote counts for this election, ordered by votes (winner first)
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   CASE WHEN c.vote_count = (SELECT MAX(vote_count) FROM candidate WHERE election_id = ?) 
                        THEN 1 ELSE 0 END as is_winner
            FROM candidate c 
            WHERE c.election_id = ? 
            ORDER BY c.vote_count DESC, c.name ASC
        ");
        $stmt->execute([$election['id'], $election['id']]);
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total votes for this election
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_votes FROM vote WHERE election_id = ?");
        $stmt->execute([$election['id']]);
        $total_votes = $stmt->fetchColumn();
        
        $election['candidates'] = $candidates;
        $election['total_votes'] = $total_votes;
        $results[] = $election;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $results
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>