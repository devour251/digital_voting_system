<?php
// Get candidates for a specific election
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view candidates');
    }

    // Get election ID from request
    $electionId = null;
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['election_id'])) {
        $electionId = intval($_GET['election_id']);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $electionId = isset($input['election_id']) ? intval($input['election_id']) : null;
    }
    
    if (!$electionId) {
        throw new Exception('Election ID is required');
    }
    
    // ENHANCED: Verify election exists and get election details (FIXED table names)
    $electionQuery = "SELECT election_id as id, election_name as title, description, start_date, end_date, status 
                      FROM election WHERE election_id = ?";
    $electionStmt = $conn->prepare($electionQuery);
    $electionStmt->bind_param("i", $electionId);
    $electionStmt->execute();
    $electionResult = $electionStmt->get_result();
    
    if ($electionResult->num_rows === 0) {
        throw new Exception('Election not found');
    }
    
    $election = $electionResult->fetch_assoc();
    
    // ENHANCED: Get candidates for this election (FIXED table names and added more info)
    $candidatesQuery = "SELECT 
        c.candidate_id as id,
        c.candidate_name as name,
        c.candidate_position as party,
        c.manifesto,
        c.vote_count,
        c.is_active,
        v.voter_name as voter_full_name,
        v.usn as voter_usn,
        v.department as voter_department
    FROM candidate c 
    LEFT JOIN voter v ON c.voter_id = v.voter_id
    WHERE c.election_id = ? AND c.is_active = 1
    ORDER BY c.candidate_name ASC";
    
    $candidatesStmt = $conn->prepare($candidatesQuery);
    $candidatesStmt->bind_param("i", $electionId);
    $candidatesStmt->execute();
    $candidatesResult = $candidatesStmt->get_result();
    
    $candidates = [];
    while ($row = $candidatesResult->fetch_assoc()) {
        // ENHANCED: Add deletion policy for each candidate
        $row['can_delete'] = ($election['status'] === 'upcoming' && (int)$row['vote_count'] === 0);
        $row['deletion_reason'] = '';
        
        if ($election['status'] !== 'upcoming') {
            $row['deletion_reason'] = "Cannot delete candidate from " . $election['status'] . " election";
        } elseif ((int)$row['vote_count'] > 0) {
            $row['deletion_reason'] = "Cannot delete candidate with " . $row['vote_count'] . " votes";
        }
        
        $candidates[] = $row;
    }
    
    // ENHANCED: Check if user has already voted in this election (FIXED table reference)
    $voteCheckQuery = "SELECT candidate_id, voted_at FROM votes WHERE voter_id = ? AND election_id = ?";
    $voteCheckStmt = $conn->prepare($voteCheckQuery);
    $voteCheckStmt->bind_param("ii", $_SESSION['user_id'], $electionId);
    $voteCheckStmt->execute();
    $voteCheckResult = $voteCheckStmt->get_result();
    
    $userVote = null;
    if ($voteCheckResult->num_rows > 0) {
        $userVote = $voteCheckResult->fetch_assoc();
    }
    
    // ENHANCED: Check election status with additional safety checks
    $currentDateTime = date('Y-m-d H:i:s');
    $isOngoing = ($election['start_date'] <= $currentDateTime && $election['end_date'] >= $currentDateTime);
    $isCompleted = ($election['end_date'] < $currentDateTime);
    $isUpcoming = ($election['start_date'] > $currentDateTime);
    
    // ENHANCED: Calculate total votes and participation
    $totalVotesQuery = "SELECT COUNT(*) as total_votes FROM votes WHERE election_id = ?";
    $totalVotesStmt = $conn->prepare($totalVotesQuery);
    $totalVotesStmt->bind_param("i", $electionId);
    $totalVotesStmt->execute();
    $totalVotesResult = $totalVotesStmt->get_result();
    $totalVotes = $totalVotesResult->fetch_assoc()['total_votes'];
    
    echo json_encode([
        'success' => true,
        'data' => [
            'election' => $election,
            'candidates' => $candidates,
            'user_vote' => $userVote,
            'statistics' => [
                'total_candidates' => count($candidates),
                'total_votes' => (int)$totalVotes,
                'candidates_with_votes' => count(array_filter($candidates, function($c) { return $c['vote_count'] > 0; }))
            ],
            'voting_status' => [
                'is_ongoing' => $isOngoing,
                'is_completed' => $isCompleted,
                'is_upcoming' => $isUpcoming,
                'can_vote' => $isOngoing && !$userVote,
                'has_voted' => $userVote !== null,
                'status_message' => $isUpcoming ? 'Voting has not started yet' : 
                                   ($isOngoing ? 'Voting is currently active' : 'Voting has ended')
            ],
            'management_policy' => [
                'can_modify_candidates' => $isUpcoming && $totalVotes === 0,
                'modification_reason' => $isUpcoming ? 
                    ($totalVotes > 0 ? 'Cannot modify - votes already cast' : 'Modifications allowed') :
                    'Cannot modify - election has started/ended'
            ]
        ],
        'message' => 'Candidates fetched successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_election_candidates.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => [
            'election' => null,
            'candidates' => [],
            'user_vote' => null,
            'statistics' => [
                'total_candidates' => 0,
                'total_votes' => 0,
                'candidates_with_votes' => 0
            ],
            'voting_status' => [
                'is_ongoing' => false,
                'is_completed' => false,
                'is_upcoming' => false,
                'can_vote' => false,
                'has_voted' => false,
                'status_message' => 'Error loading election data'
            ],
            'management_policy' => [
                'can_modify_candidates' => false,
                'modification_reason' => 'Error - cannot determine election status'
            ]
        ]
    ]);
}

$conn->close();
?>