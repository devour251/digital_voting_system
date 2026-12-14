<?php
// Check if user has voted in a specific election
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to check vote status');
    }

    // Get election ID
    $electionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;
    
    if ($electionId <= 0) {
        throw new Exception('Valid election ID is required');
    }
    
    $voterId = $_SESSION['user_id'];
    
    // Check if user has voted
    $voteQuery = "SELECT 
        v.vote_id,
        v.voted_at,
        c.candidate_name,
        c.candidate_position,
        vo.voter_name as candidate_voter_name,
        vo.usn as candidate_usn,
        vo.department as candidate_department
    FROM votes v
    JOIN candidate c ON v.candidate_id = c.candidate_id
    JOIN voter vo ON c.voter_id = vo.voter_id
    WHERE v.election_id = ? AND v.voter_id = ?";
    
    $voteStmt = $conn->prepare($voteQuery);
    $voteStmt->bind_param("ii", $electionId, $voterId);
    $voteStmt->execute();
    $voteResult = $voteStmt->get_result();
    
    $hasVoted = $voteResult->num_rows > 0;
    $voteDetails = null;
    
    if ($hasVoted) {
        $voteDetails = $voteResult->fetch_assoc();
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'has_voted' => $hasVoted,
            'vote_details' => $voteDetails
        ],
        'message' => $hasVoted ? 'User has voted' : 'User has not voted'
    ]);
    
} catch (Exception $e) {
    error_log("Error in check_vote_status.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => [
            'has_voted' => false,
            'vote_details' => null
        ]
    ]);
}

$conn->close();
?>