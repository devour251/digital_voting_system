<?php
// Get ongoing and upcoming elections for users
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view elections');
    }

    $currentDateTime = date('Y-m-d H:i:s');
    $userId = $_SESSION['user_id'];
    
    // Get ongoing elections (current time between start and end date)
    $ongoingQuery = "SELECT 
        e.election_id,
        e.election_name,
        e.description,
        e.start_date,
        e.end_date,
        e.status,
        COUNT(c.candidate_id) as candidate_count,
        (
            SELECT COUNT(*) 
            FROM votes v 
            WHERE v.election_id = e.election_id AND v.voter_id = ?
        ) as user_voted
    FROM election e 
    LEFT JOIN candidate c ON e.election_id = c.election_id AND c.is_active = TRUE
    WHERE e.start_date <= ? AND e.end_date >= ? 
    AND e.status IN ('ongoing', 'upcoming')
    GROUP BY e.election_id 
    ORDER BY e.start_date ASC";
    
    $ongoingStmt = $conn->prepare($ongoingQuery);
    $ongoingStmt->bind_param("iss", $userId, $currentDateTime, $currentDateTime);
    $ongoingStmt->execute();
    $ongoingResult = $ongoingStmt->get_result();
    $ongoingElections = [];
    
    while ($row = $ongoingResult->fetch_assoc()) {
        $row['user_voted'] = (bool)$row['user_voted'];
        $row['can_vote'] = !$row['user_voted'] && $row['candidate_count'] > 0;
        $ongoingElections[] = $row;
    }
    
    // Get upcoming elections (start date in future)
    $upcomingQuery = "SELECT 
        e.election_id,
        e.election_name,
        e.description,
        e.start_date,
        e.end_date,
        e.status,
        COUNT(c.candidate_id) as candidate_count
    FROM election e 
    LEFT JOIN candidate c ON e.election_id = c.election_id AND c.is_active = TRUE
    WHERE e.start_date > ? 
    AND e.status = 'upcoming'
    GROUP BY e.election_id 
    ORDER BY e.start_date ASC";
    
    $upcomingStmt = $conn->prepare($upcomingQuery);
    $upcomingStmt->bind_param("s", $currentDateTime);
    $upcomingStmt->execute();
    $upcomingResult = $upcomingStmt->get_result();
    $upcomingElections = [];
    
    while ($row = $upcomingResult->fetch_assoc()) {
        $row['user_voted'] = false;
        $row['can_vote'] = false; // Can't vote on upcoming elections
        $upcomingElections[] = $row;
    }
    
    // Get completed elections for results viewing
    $completedQuery = "SELECT 
        e.election_id,
        e.election_name,
        e.description,
        e.start_date,
        e.end_date,
        e.status,
        COUNT(c.candidate_id) as candidate_count,
        (
            SELECT COUNT(*) 
            FROM votes v 
            WHERE v.election_id = e.election_id
        ) as total_votes,
        (
            SELECT COUNT(*) 
            FROM votes v 
            WHERE v.election_id = e.election_id AND v.voter_id = ?
        ) as user_voted
    FROM election e 
    LEFT JOIN candidate c ON e.election_id = c.election_id AND c.is_active = TRUE
    WHERE e.end_date < ? 
    AND e.status = 'completed'
    GROUP BY e.election_id 
    ORDER BY e.end_date DESC";
    
    $completedStmt = $conn->prepare($completedQuery);
    $completedStmt->bind_param("is", $userId, $currentDateTime);
    $completedStmt->execute();
    $completedResult = $completedStmt->get_result();
    $completedElections = [];
    
    while ($row = $completedResult->fetch_assoc()) {
        $row['user_voted'] = (bool)$row['user_voted'];
        $row['can_vote'] = false; // Can't vote on completed elections
        $completedElections[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'ongoing' => $ongoingElections,
            'upcoming' => $upcomingElections,
            'completed' => $completedElections
        ],
        'message' => 'Elections fetched successfully',
        'current_time' => $currentDateTime
    ]);
    
} catch (Exception $e) {
    error_log("Error in user_elections.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => [
            'ongoing' => [],
            'upcoming' => [],
            'completed' => []
        ]
    ]);
}

$conn->close();
?>