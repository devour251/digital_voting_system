<?php
// Get election results
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view results');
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
    
    // Check if results should be visible (election must be completed or ongoing)
    $currentDateTime = date('Y-m-d H:i:s');
    $showResults = (
        $election['status'] === 'completed' || 
        ($currentDateTime >= $election['start_date'] && $election['status'] === 'ongoing')
    );
    
    if (!$showResults) {
        echo json_encode([
            'success' => true,
            'message' => 'Results not available yet',
            'data' => [
                'election' => $election,
                'results_available' => false,
                'candidates' => [],
                'total_votes' => 0,
                'winner' => null
            ]
        ]);
        exit;
    }
    
    // Get candidates with their vote counts and voter details
    $resultsQuery = "SELECT 
        c.candidate_id,
        c.candidate_name,
        c.candidate_position,
        c.manifesto,
        c.vote_count,
        v.voter_name,
        v.usn,
        v.department,
        RANK() OVER (ORDER BY c.vote_count DESC) as ranking
    FROM candidate c
    JOIN voter v ON c.voter_id = v.voter_id
    WHERE c.election_id = ? AND c.is_active = TRUE
    ORDER BY c.vote_count DESC, c.candidate_name ASC";
    
    $resultsStmt = $conn->prepare($resultsQuery);
    $resultsStmt->bind_param("i", $electionId);
    $resultsStmt->execute();
    $resultsResult = $resultsStmt->get_result();
    
    $candidates = [];
    $totalVotes = 0;
    $winner = null;
    
    while ($row = $resultsResult->fetch_assoc()) {
        $totalVotes += $row['vote_count'];
        
        // Calculate percentage
        $row['vote_percentage'] = $totalVotes > 0 ? round(($row['vote_count'] / $totalVotes) * 100, 2) : 0;
        
        // Determine winner (first candidate with highest votes)
        if ($winner === null && $row['vote_count'] > 0) {
            $winner = $row;
        }
        
        $candidates[] = $row;
    }
    
    // Recalculate percentages now that we have total votes
    foreach ($candidates as &$candidate) {
        $candidate['vote_percentage'] = $totalVotes > 0 ? round(($candidate['vote_count'] / $totalVotes) * 100, 2) : 0;
    }
    
    // Get total number of eligible voters
    $voterCountQuery = "SELECT COUNT(*) as total_voters FROM voter WHERE is_active = TRUE";
    $voterCountResult = $conn->query($voterCountQuery);
    $totalVoters = $voterCountResult->fetch_assoc()['total_voters'];
    
    // Calculate turnout
    $turnout = $totalVoters > 0 ? round(($totalVotes / $totalVoters) * 100, 2) : 0;
    
    // Check if current user voted
    $userVoteQuery = "SELECT candidate_id, voted_at FROM votes WHERE election_id = ? AND voter_id = ?";
    $userVoteStmt = $conn->prepare($userVoteQuery);
    $userVoteStmt->bind_param("ii", $electionId, $_SESSION['user_id']);
    $userVoteStmt->execute();
    $userVoteResult = $userVoteStmt->get_result();
    $userVote = $userVoteResult->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'election' => $election,
            'results_available' => true,
            'candidates' => $candidates,
            'total_votes' => $totalVotes,
            'total_voters' => $totalVoters,
            'turnout_percentage' => $turnout,
            'winner' => $winner,
            'user_vote' => $userVote,
            'is_completed' => $election['status'] === 'completed'
        ],
        'message' => 'Results fetched successfully'
    ]);
    
} catch (Exception $e) {
    error_log("Error in election_results.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => [
            'election' => null,
            'results_available' => false,
            'candidates' => [],
            'total_votes' => 0,
            'winner' => null
        ]
    ]);
}

$conn->close();
?>