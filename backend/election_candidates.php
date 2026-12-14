<?php
// Get candidates for a specific election
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view candidates');
    }

    // Get election ID
    $electionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;
    
    if ($electionId <= 0) {
        throw new Exception('Valid election ID is required');
    }
    
    // Verify election exists and get election details
    $electionQuery = "SELECT 
        election_id,
        election_name,
        description,
        start_date,
        end_date,
        status
    FROM election 
    WHERE election_id = ?";
    
    $electionStmt = $conn->prepare($electionQuery);
    $electionStmt->bind_param("i", $electionId);
    $electionStmt->execute();
    $electionResult = $electionStmt->get_result();
    
    if ($electionResult->num_rows === 0) {
        throw new Exception('Election not found');
    }
    
    $election = $electionResult->fetch_assoc();
    
    // Check if user has already voted in this election
    $voteCheckQuery = "SELECT vote_id FROM votes WHERE election_id = ? AND voter_id = ?";
    $voteCheckStmt = $conn->prepare($voteCheckQuery);
    $voteCheckStmt->bind_param("ii", $electionId, $_SESSION['user_id']);
    $voteCheckStmt->execute();
    $voteCheckResult = $voteCheckStmt->get_result();
    $userHasVoted = $voteCheckResult->num_rows > 0;
    
    // Get candidates for this election
    $candidatesQuery = "SELECT 
        c.candidate_id,
        c.candidate_name,
        c.candidate_position,
        c.manifesto,
        c.vote_count,
        v.voter_name,
        v.usn,
        v.department,
        c.created_at
    FROM candidate c
    JOIN voter v ON c.voter_id = v.voter_id
    WHERE c.election_id = ? AND c.is_active = TRUE
    ORDER BY c.candidate_name ASC";
    
    $candidatesStmt = $conn->prepare($candidatesQuery);
    $candidatesStmt->bind_param("i", $electionId);
    $candidatesStmt->execute();
    $candidatesResult = $candidatesStmt->get_result();
    
    $candidates = [];
    while ($row = $candidatesResult->fetch_assoc()) {
        $candidates[] = $row;
    }
    
    // Determine if voting is currently allowed
    $currentDateTime = date('Y-m-d H:i:s');
    $canVote = (
        !$userHasVoted && 
        $currentDateTime >= $election['start_date'] && 
        $currentDateTime <= $election['end_date'] &&
        in_array($election['status'], ['ongoing', 'upcoming'])
    );
    
    echo json_encode([
        'success' => true,
        'data' => [
            'election' => $election,
            'candidates' => $candidates,
            'user_has_voted' => $userHasVoted,
            'can_vote' => $canVote,
            'total_candidates' => count($candidates)
        ],
        'message' => 'Candidates fetched successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Error in election_candidates.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => [
            'election' => null,
            'candidates' => [],
            'user_has_voted' => false,
            'can_vote' => false,
            'total_candidates' => 0
        ]
    ]);
}

$conn->close();
?>