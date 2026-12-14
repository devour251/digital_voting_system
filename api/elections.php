<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config/database.php';

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please log in to view elections');
    }
    
    $userId = $_SESSION['user_id'];
    
    // Get ongoing elections
    $ongoingSql = "SELECT 
                        e.id,
                        e.title,
                        e.description,
                        e.start_date,
                        e.end_date,
                        e.status,
                        COUNT(DISTINCT c.id) as candidate_count,
                        CASE WHEN v.voter_id IS NOT NULL THEN 1 ELSE 0 END as has_voted
                   FROM election e
                   LEFT JOIN candidate c ON e.id = c.election_id AND c.is_active = TRUE
                   LEFT JOIN votes v ON e.id = v.election_id AND v.voter_id = ?
                   WHERE e.start_date <= NOW() 
                   AND e.end_date >= NOW()
                   GROUP BY e.id, e.title, e.description, e.start_date, e.end_date, e.status, v.voter_id
                   ORDER BY e.start_date ASC";
    
    $ongoingStmt = $conn->prepare($ongoingSql);
    $ongoingStmt->bind_param("i", $userId);
    $ongoingStmt->execute();
    $ongoingResult = $ongoingStmt->get_result();
    
    $ongoingElections = [];
    while ($election = $ongoingResult->fetch_assoc()) {
        $ongoingElections[] = [
            'election_id' => intval($election['id']),
            'title' => $election['title'],
            'description' => $election['description'] ?? 'No description available',
            'start_date' => $election['start_date'],
            'end_date' => $election['end_date'],
            'status' => 'ongoing',
            'candidate_count' => intval($election['candidate_count']),
            'has_voted' => intval($election['has_voted'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Elections loaded successfully',
        'data' => [
            'ongoing' => $ongoingElections
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Elections loading failed: ' . $e->getMessage()
    ]);
}

$conn->close();
?>