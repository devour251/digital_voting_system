<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "uvce_voting_system";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$conn->set_charset("utf8");

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view elections');
    }

    $currentDateTime = date('Y-m-d H:i:s');
    
    // Get ongoing elections
    $ongoingQuery = "SELECT 
        e.id,
        e.title,
        e.description,
        e.start_date,
        e.end_date,
        e.status,
        COUNT(c.id) as candidate_count,
        (
            SELECT COUNT(*) 
            FROM votes v 
            WHERE v.election_id = e.id AND v.voter_id = ?
        ) as user_voted
    FROM election e 
    LEFT JOIN candidate c ON e.id = c.election_id 
    WHERE e.start_date <= ? AND e.end_date >= ? 
    GROUP BY e.id 
    ORDER BY e.start_date ASC";
    
    $ongoingStmt = $conn->prepare($ongoingQuery);
    $ongoingStmt->bind_param("iss", $_SESSION['user_id'], $currentDateTime, $currentDateTime);
    $ongoingStmt->execute();
    $ongoingResult = $ongoingStmt->get_result();
    $ongoingElections = [];
    
    while ($row = $ongoingResult->fetch_assoc()) {
        $row['user_voted'] = (bool)$row['user_voted'];
        $ongoingElections[] = $row;
    }
    
    // Get completed elections
    $completedQuery = "SELECT 
        e.id,
        e.title,
        e.description,
        e.start_date,
        e.end_date,
        e.status,
        COUNT(c.id) as candidate_count,
        (
            SELECT COUNT(*) 
            FROM votes v 
            WHERE v.election_id = e.id
        ) as total_votes
    FROM election e 
    LEFT JOIN candidate c ON e.id = c.election_id 
    WHERE e.end_date < ? 
    GROUP BY e.id 
    ORDER BY e.end_date DESC";
    
    $completedStmt = $conn->prepare($completedQuery);
    $completedStmt->bind_param("s", $currentDateTime);
    $completedStmt->execute();
    $completedResult = $completedStmt->get_result();
    $completedElections = [];
    
    while ($row = $completedResult->fetch_assoc()) {
        $completedElections[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'ongoing' => $ongoingElections,
            'completed' => $completedElections
        ],
        'message' => 'Elections fetched successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'data' => ['ongoing' => [], 'completed' => []]
    ]);
}

$conn->close();
?>