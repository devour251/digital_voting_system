<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/database.php';

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view candidates');
    }
    
    $electionId = $_GET['election_id'] ?? null;
    
    if (!$electionId) {
        throw new Exception("Election ID is required");
    }
    
    // Validate election exists
    $electionSql = "SELECT id, title, status FROM election WHERE id = ?";
    $electionStmt = $conn->prepare($electionSql);
    $electionStmt->bind_param("i", $electionId);
    $electionStmt->execute();
    $electionResult = $electionStmt->get_result();
    $election = $electionResult->fetch_assoc();
    
    if (!$election) {
        throw new Exception("Election not found");
    }
    
    // Get candidates
    $candidatesSql = "SELECT 
                        c.id as candidate_id,
                        c.name as candidate_name,
                        c.party as candidate_description,
                        c.position as candidate_position,
                        c.vote_count,
                        c.is_active
                     FROM candidate c
                     WHERE c.election_id = ? AND c.is_active = TRUE
                     ORDER BY c.name ASC";
    
    $candidatesStmt = $conn->prepare($candidatesSql);
    $candidatesStmt->bind_param("i", $electionId);
    $candidatesStmt->execute();
    $candidatesResult = $candidatesStmt->get_result();
    
    $candidates = [];
    while ($candidate = $candidatesResult->fetch_assoc()) {
        $candidates[] = [
            'candidate_id' => intval($candidate['candidate_id']),
            'candidate_name' => $candidate['candidate_name'],
            'candidate_description' => $candidate['candidate_description'] ?? 'Independent',
            'candidate_position' => $candidate['candidate_position'] ?? '',
            'vote_count' => intval($candidate['vote_count']),
            'is_active' => boolval($candidate['is_active'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Candidates loaded successfully',
        'data' => $candidates,
        'election' => [
            'election_id' => intval($election['id']),
            'title' => $election['title'],
            'status' => $election['status']
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Candidates loading failed: ' . $e->getMessage()
    ]);
}

$conn->close();
?>