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
    
    // ENHANCED: Get elections with candidate count, vote count, and deletion policy info
    $query = "SELECT e.election_id as id,
                     e.election_name as title,
                     e.description,
                     e.start_date,
                     e.end_date,
                     e.status as stored_status,
                     e.created_at,
                     COUNT(DISTINCT c.candidate_id) as candidate_count,
                     COUNT(DISTINCT v.vote_id) as vote_count,
                     a.admin_name as created_by_name,
                     CASE 
                         WHEN NOW() < e.start_date THEN 'upcoming'
                         WHEN NOW() BETWEEN e.start_date AND e.end_date THEN 'ongoing'
                         WHEN NOW() > e.end_date THEN 'completed'
                         ELSE 'upcoming'
                     END as current_status
              FROM election e 
              LEFT JOIN candidate c ON e.election_id = c.election_id AND c.is_active = 1
              LEFT JOIN votes v ON e.election_id = v.election_id
              LEFT JOIN admin a ON e.created_by = a.admin_id
              GROUP BY e.election_id 
              ORDER BY 
                  CASE 
                      WHEN NOW() < e.start_date THEN 2
                      WHEN NOW() BETWEEN e.start_date AND e.end_date THEN 1  
                      WHEN NOW() > e.end_date THEN 3
                  END,
                  e.start_date ASC";
    
    $result = $conn->query($query);
    $elections = [];
    
    // ENHANCED: Prepare statement for updating election status if needed
    $updateStatusStmt = $conn->prepare("UPDATE election SET status = ? WHERE election_id = ?");
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Store original dates for processing
            $originalStartDate = $row['start_date'];
            $originalEndDate = $row['end_date'];
            
            // ENHANCED: Update stored status if it differs from current status
            if ($row['stored_status'] !== $row['current_status']) {
                $updateStatusStmt->bind_param('si', $row['current_status'], $row['id']);
                $updateStatusStmt->execute();
            }
            
            // ENHANCED: Determine if election can be deleted (deletion policy)
            $can_delete = ($row['current_status'] === 'upcoming' && (int)$row['vote_count'] === 0);
            $deletion_reason = '';
            
            if ($row['current_status'] !== 'upcoming') {
                $deletion_reason = "Cannot delete " . $row['current_status'] . " elections";
            } elseif ((int)$row['vote_count'] > 0) {
                $deletion_reason = "Cannot delete election with " . $row['vote_count'] . " votes";
            }
            
            // Format dates for display
            $row['start_date_formatted'] = date('M d, Y g:i A', strtotime($originalStartDate));
            $row['end_date_formatted'] = date('M d, Y g:i A', strtotime($originalEndDate));
            
            // Keep original dates for frontend processing
            $row['start_date'] = $originalStartDate;
            $row['end_date'] = $originalEndDate;
            
            // Use the dynamically calculated status from SQL query
            $row['status'] = $row['current_status'];
            
            // ENHANCED: Add deletion policy information
            $row['can_delete'] = $can_delete;
            $row['deletion_reason'] = $deletion_reason;
            $row['vote_count'] = (int)$row['vote_count'];
            $row['candidate_count'] = (int)$row['candidate_count'];
            
            // Remove the current_status field as it's not needed in response
            unset($row['current_status']);
            unset($row['stored_status']);
            
            $elections[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'elections' => $elections,
        'count' => count($elections),
        'deletion_policy' => 'Only upcoming elections without votes can be deleted to preserve data integrity',
        'status_updated' => 'Election statuses automatically synchronized with current time'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching elections: ' . $e->getMessage(),
        'elections' => []
    ]);
}

$conn->close();
?>