<?php
require_once 'config.php';

// Set content type and CORS headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Allow both DELETE and POST methods
if (!in_array($_SERVER['REQUEST_METHOD'], ['DELETE', 'POST'])) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = $_POST;
    }
    
    $electionId = $input['election_id'] ?? $_GET['election_id'] ?? null;
    
    if (!$electionId) {
        throw new Exception("Election ID is required");
    }
    
    // Check if election exists and get its details
    $stmt = $pdo->prepare("
        SELECT election_id, election_name, status, start_date, end_date 
        FROM election 
        WHERE election_id = ?
    ");
    $stmt->execute([$electionId]);
    $election = $stmt->fetch();
    
    if (!$election) {
        throw new Exception("Election not found");
    }
    
    // STRICT DELETION POLICY: Only allow deletion of upcoming elections
    if ($election['status'] !== 'upcoming') {
        throw new Exception("Cannot delete " . $election['status'] . " elections. Only upcoming elections can be deleted to preserve data integrity.");
    }
    
    // Double-check: Ensure election hasn't started yet
    $current_time = date('Y-m-d H:i:s');
    if ($election['start_date'] <= $current_time) {
        throw new Exception("Cannot delete election that has already started. Election began: " . $election['start_date']);
    }
    
    // Check if election has any votes (additional safety check)
    $stmt = $pdo->prepare("SELECT COUNT(*) as vote_count FROM votes WHERE election_id = ?");
    $stmt->execute([$electionId]);
    $voteResult = $stmt->fetch();
    
    if ($voteResult['vote_count'] > 0) {
        throw new Exception("Cannot delete election with existing votes. Found " . $voteResult['vote_count'] . " votes. Please archive this election instead.");
    }
    
    // Check if election has candidates
    $stmt = $pdo->prepare("SELECT COUNT(*) as candidate_count FROM candidate WHERE election_id = ?");
    $stmt->execute([$electionId]);
    $candidateResult = $stmt->fetch();
    
    // Start transaction for safe deletion
    $pdo->beginTransaction();
    
    try {
        // Log the deletion for audit trail
        $stmt = $pdo->prepare("
            INSERT INTO election_audit_log (action, election_id, election_name, admin_action, action_timestamp) 
            VALUES ('DELETE', ?, ?, 'Election deleted before start', NOW())
        ");
        
        // ENHANCED: Set proper AUTO_INCREMENT for audit log to avoid ID collisions
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS election_audit_log (
                log_id INT AUTO_INCREMENT PRIMARY KEY,
                action ENUM('CREATE', 'UPDATE', 'DELETE', 'ARCHIVE') NOT NULL,
                election_id INT NOT NULL,
                election_name VARCHAR(100) NOT NULL,
                admin_action TEXT,
                action_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) AUTO_INCREMENT = 70000
        ");
        
        $stmt->execute([$electionId, $election['election_name']]);
        
        // Delete candidates first (foreign key constraint)
        if ($candidateResult['candidate_count'] > 0) {
            $stmt = $pdo->prepare("DELETE FROM candidate WHERE election_id = ?");
            $stmt->execute([$electionId]);
        }
        
        // Delete any feedback related to this election
        $stmt = $pdo->prepare("UPDATE feedback SET election_id = NULL WHERE election_id = ?");
        $stmt->execute([$electionId]);
        
        // Finally delete the election
        $stmt = $pdo->prepare("DELETE FROM election WHERE election_id = ?");
        $stmt->execute([$electionId]);
        
        // Commit transaction
        $pdo->commit();
        
        // Success response
        echo json_encode([
            'success' => true,
            'message' => "Election '{$election['election_name']}' deleted successfully",
            'details' => [
                'election_id' => $electionId,
                'candidates_removed' => $candidateResult['candidate_count'],
                'status' => 'deleted_before_start'
            ]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw new Exception("Failed to delete election: " . $e->getMessage());
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'policy' => 'Only upcoming elections (not yet started) can be deleted to maintain data integrity'
    ]);
}
?>