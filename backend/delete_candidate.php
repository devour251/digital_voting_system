<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    echo json_encode(['success' => false, 'message' => 'Only POST/DELETE methods allowed']);
    exit;
}

try {
    require_once 'config.php';
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    if (!isset($input['candidate_id'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Candidate ID is required'
        ]);
        exit;
    }
    
    $candidate_id = (int)$input['candidate_id'];
    
    // Check if candidate exists and get election details (using correct table and column names)
    $checkQuery = "SELECT c.candidate_id, c.candidate_name, e.election_name as election_title, 
                          e.status as election_status, e.start_date, e.end_date
                   FROM candidate c 
                   LEFT JOIN election e ON c.election_id = e.election_id 
                   WHERE c.candidate_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('i', $candidate_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Candidate not found'
        ]);
        exit;
    }
    
    $candidate = $result->fetch_assoc();
    
    // ENHANCED: Check election status - only allow candidate deletion from upcoming elections
    if ($candidate['election_status'] !== 'upcoming') {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete candidate from ' . $candidate['election_status'] . ' election. Only candidates from upcoming elections can be deleted.',
            'policy' => 'Candidate deletion policy: Only upcoming elections allow candidate modifications'
        ]);
        exit;
    }
    
    // ENHANCED: Double-check election hasn't started
    $current_time = date('Y-m-d H:i:s');
    if ($candidate['start_date'] <= $current_time) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete candidate from election that has already started. Election began: ' . $candidate['start_date'],
            'policy' => 'Data integrity protection: No modifications after election start'
        ]);
        exit;
    }
    
    // Check if there are any votes for this candidate
    $voteCheck = "SELECT COUNT(*) as vote_count FROM votes WHERE candidate_id = ?";
    $voteStmt = $conn->prepare($voteCheck);
    $voteStmt->bind_param('i', $candidate_id);
    $voteStmt->execute();
    $voteResult = $voteStmt->get_result();
    $voteCount = $voteResult->fetch_assoc()['vote_count'];
    
    if ($voteCount > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete candidate with existing votes (' . $voteCount . ' votes cast)',
            'policy' => 'Data integrity protection: Candidates with votes cannot be deleted'
        ]);
        exit;
    }
    
    // ENHANCED: Start transaction for safe deletion
    $conn->autocommit(FALSE);
    
    try {
        // ENHANCED: Create audit log table if it doesn't exist  
        $createAuditTable = "CREATE TABLE IF NOT EXISTS candidate_audit_log (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            action ENUM('CREATE', 'UPDATE', 'DELETE') NOT NULL,
            candidate_id INT NOT NULL,
            candidate_name VARCHAR(100) NOT NULL,
            election_name VARCHAR(100) NOT NULL,
            admin_action TEXT,
            action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) AUTO_INCREMENT = 80000";
        $conn->query($createAuditTable);
        
        // ENHANCED: Log the deletion for audit trail
        $logQuery = "INSERT INTO candidate_audit_log (action, candidate_id, candidate_name, election_name, admin_action) 
                     VALUES ('DELETE', ?, ?, ?, 'Candidate deleted from upcoming election')";
        $logStmt = $conn->prepare($logQuery);
        $logStmt->bind_param('iss', $candidate_id, $candidate['candidate_name'], $candidate['election_title']);
        $logStmt->execute();
        
        // Delete the candidate
        $deleteQuery = "DELETE FROM candidate WHERE candidate_id = ?";
        $deleteStmt = $conn->prepare($deleteQuery);
        $deleteStmt->bind_param('i', $candidate_id);
        
        if ($deleteStmt->execute()) {
            // ENHANCED: Commit transaction
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Candidate "' . $candidate['candidate_name'] . '" deleted successfully from election "' . $candidate['election_title'] . '"',
                'details' => [
                    'candidate_id' => $candidate_id,
                    'election_status' => 'upcoming',
                    'action_logged' => true
                ]
            ]);
        } else {
            // ENHANCED: Rollback on failure
            $conn->rollback();
            echo json_encode([
                'success' => false,
                'message' => 'Failed to delete candidate: ' . $conn->error
            ]);
        }
        
    } catch (Exception $deleteError) {
        // ENHANCED: Rollback transaction on error
        $conn->rollback();
        throw new Exception("Failed to delete candidate: " . $deleteError->getMessage());
    }
    
    // ENHANCED: Restore autocommit
    $conn->autocommit(TRUE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error deleting candidate: ' . $e->getMessage()
    ]);
}

$conn->close();
?>