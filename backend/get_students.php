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
    
    // Get students with voting statistics
    $query = "SELECT v.*, 
                     COUNT(vo.vote_id) as votes_cast,
                     GROUP_CONCAT(DISTINCT e.election_name SEPARATOR ', ') as elections_participated
              FROM voter v 
              LEFT JOIN votes vo ON v.voter_id = vo.voter_id 
              LEFT JOIN election e ON vo.election_id = e.election_id 
              GROUP BY v.voter_id 
              ORDER BY v.created_at DESC";
    
    $result = $conn->query($query);
    $students = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Map database columns to expected frontend field names
            $student = [
                'id' => $row['voter_id'],
                'name' => $row['voter_name'] ?? 'Unknown',
                'usn' => $row['usn'] ?? 'N/A',
                'department' => $row['department'] ?? 'N/A',
                'email' => $row['voter_email'] ?? 'N/A',
                'phone' => $row['voter_phone'] ?? 'N/A',
                'status' => $row['is_active'] ? 'VERIFIED' : 'PENDING',
                'votes_cast' => $row['votes_cast'] ?? 0,
                'elections_participated' => $row['elections_participated'] ?? 'None',
                'created_at' => $row['created_at'],
                'created_at_formatted' => date('M d, Y', strtotime($row['created_at'])),
                'last_login' => 'N/A' // This would need to be tracked separately
            ];
            
            $students[] = $student;
        }
    }
    
    echo json_encode([
        'success' => true,
        'students' => $students,
        'count' => count($students)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching students: ' . $e->getMessage(),
        'students' => []
    ]);
}

$conn->close();
?>