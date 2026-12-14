<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/database.php';

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view results');
    }
    
    // Get completed elections with results
    $electionsSql = "SELECT 
                        e.id,
                        e.title,
                        e.description,
                        e.start_date,
                        e.end_date,
                        e.status,
                        COUNT(DISTINCT v.id) as total_votes
                     FROM election e
                     LEFT JOIN votes v ON e.id = v.election_id
                     WHERE e.end_date < NOW()
                     GROUP BY e.id, e.title, e.description, e.start_date, e.end_date, e.status
                     ORDER BY e.end_date DESC";
    
    $electionsStmt = $conn->prepare($electionsSql);
    $electionsStmt->execute();
    $electionsResult = $electionsStmt->get_result();
    
    $results = [];
    
    while ($election = $electionsResult->fetch_assoc()) {
        // Get candidates with vote counts for this election
        $candidatesSql = "SELECT 
                            c.id,
                            c.name as candidate_name,
                            c.party as candidate_description,
                            c.vote_count as votes
                         FROM candidate c
                         WHERE c.election_id = ? AND c.is_active = TRUE
                         ORDER BY c.vote_count DESC, c.name ASC";
        
        $candidatesStmt = $conn->prepare($candidatesSql);
        $candidatesStmt->bind_param("i", $election['id']);
        $candidatesStmt->execute();
        $candidatesResult = $candidatesStmt->get_result();
        
        $candidates = [];
        $winner = null;
        $maxVotes = 0;
        
        while ($candidate = $candidatesResult->fetch_assoc()) {
            $candidateData = [
                'candidate_id' => intval($candidate['id']),
                'candidate_name' => $candidate['candidate_name'],
                'candidate_description' => $candidate['candidate_description'] ?? 'Independent',
                'votes' => intval($candidate['votes'])
            ];
            
            // Determine winner (candidate with most votes)
            if ($candidateData['votes'] > $maxVotes) {
                $maxVotes = $candidateData['votes'];
                $winner = $candidateData;
            }
            
            $candidates[] = $candidateData;
        }
        
        // Add election result to results array
        $results[] = [
            'election_id' => intval($election['id']),
            'title' => $election['title'],
            'description' => $election['description'] ?? 'No description available',
            'start_date' => $election['start_date'],
            'end_date' => $election['end_date'],
            'status' => 'completed',
            'total_votes' => intval($election['total_votes']),
            'candidates' => $candidates,
            'winner' => $winner // This shows the winning candidate
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Election results loaded successfully',
        'data' => $results
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Results loading failed: ' . $e->getMessage()
    ]);
}

$conn->close();
?>