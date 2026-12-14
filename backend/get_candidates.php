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
    
    // Get optional election_id filter
    $election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : null;
    
    // Build query without voter_id dependency
    $query = "SELECT c.candidate_id as id,
                     c.candidate_name as name,
                     c.candidate_position as party,
                     c.election_id,
                     c.manifesto,
                     c.symbol,
                     c.vote_count,
                     c.is_active,
                     c.created_at,
                     e.election_name as election_title,
                     e.status as election_status,
                     e.start_date,
                     e.end_date
              FROM candidate c 
              LEFT JOIN election e ON c.election_id = e.election_id";
    
    if ($election_id) {
        $query .= " WHERE c.election_id = ?";
    }
    
    $query .= " ORDER BY e.start_date DESC, c.candidate_name ASC";
    
    if ($election_id) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $election_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($query);
    }
    
    $candidates = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Format the data for frontend
            $candidates[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'party' => $row['party'] ?: 'Independent',
                'symbol' => $row['symbol'] ?: '',
                'election_id' => $row['election_id'],
                'election_title' => $row['election_title'] ?: 'Unknown Election',
                'election_status' => $row['election_status'],
                'manifesto' => $row['manifesto'] ?: '',
                'vote_count' => (int)$row['vote_count'],
                'is_active' => (bool)$row['is_active'],
                'created_at' => $row['created_at'],
                'start_date' => $row['start_date'],
                'end_date' => $row['end_date']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'candidates' => $candidates,
        'count' => count($candidates)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching candidates: ' . $e->getMessage(),
        'candidates' => [],
        'count' => 0
    ]);
}

$conn->close();
?>