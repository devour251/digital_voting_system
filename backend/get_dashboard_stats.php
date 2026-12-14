<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    require_once 'config.php';
    
    // Get active elections count (using correct table name)
    $activeElectionsQuery = "SELECT COUNT(*) as count FROM election WHERE 
    NOW() BETWEEN start_date AND end_date";    $activeElectionsResult = $conn->query($activeElectionsQuery);
    $activeElections = $activeElectionsResult->fetch_assoc()['count'];
    
    // Get registered students count (using correct table name)
    $studentsQuery = "SELECT COUNT(*) as count FROM voter WHERE is_active = TRUE";
    $studentsResult = $conn->query($studentsQuery);
    $registeredStudents = $studentsResult->fetch_assoc()['count'];
    
    // Get total votes cast
    $votesQuery = "SELECT COUNT(*) as count FROM votes";
    $votesResult = $conn->query($votesQuery);
    $totalVotes = $votesResult->fetch_assoc()['count'];
    
    // Get total candidates (using correct table name)
    $candidatesQuery = "SELECT COUNT(*) as count FROM candidate WHERE is_active = TRUE";
    $candidatesResult = $conn->query($candidatesQuery);
    $totalCandidates = $candidatesResult->fetch_assoc()['count'];
    
    // Calculate voter turnout percentage
    $voterTurnout = 0;
    if ($registeredStudents > 0) {
        $uniqueVotersQuery = "SELECT COUNT(DISTINCT voter_id) as count FROM votes";
        $uniqueVotersResult = $conn->query($uniqueVotersQuery);
        $uniqueVoters = $uniqueVotersResult->fetch_assoc()['count'];
        $voterTurnout = round(($uniqueVoters / $registeredStudents) * 100, 2);
    }
    
    $response = [
        'success' => true,
        'stats' => [
            'active_elections' => (int)$activeElections,
            'registered_students' => (int)$registeredStudents,
            'total_votes' => (int)$totalVotes,
            'total_candidates' => (int)$totalCandidates,
            'voter_turnout' => (float)$voterTurnout
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading dashboard statistics: ' . $e->getMessage()
    ]);
}

$conn->close();
?>