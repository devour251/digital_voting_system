<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
    exit;
}

try {
    require_once 'config.php';
    
    // Handle both FormData and JSON input
    $input = [];
    
    // Check if data is sent as FormData (POST)
    if (!empty($_POST)) {
        $input = $_POST;
    } else {
        // Check if data is sent as JSON
        $json_input = json_decode(file_get_contents('php://input'), true);
        if ($json_input) {
            $input = $json_input;
        }
    }
    
    // Debug: Log received data
    error_log('Edit candidate - Received input: ' . print_r($input, true));
    
    // Validate required fields
    if (empty($input['candidate_id']) || empty($input['name']) || empty($input['election_id'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields: candidate_id, name, election_id',
            'received_fields' => array_keys($input)
        ]);
        exit;
    }
    
    $candidate_id = (int)$input['candidate_id'];
    $candidate_name = trim($input['name']);
    $candidate_position = isset($input['party']) ? trim($input['party']) : '';
    $election_id = (int)$input['election_id'];
    $manifesto = isset($input['manifesto']) ? trim($input['manifesto']) : '';
    $symbol = isset($input['symbol']) ? trim($input['symbol']) : '';
    
    // Verify candidate exists
    $candidateCheck = "SELECT candidate_id FROM candidate WHERE candidate_id = ?";
    $candidateStmt = $conn->prepare($candidateCheck);
    $candidateStmt->bind_param('i', $candidate_id);
    $candidateStmt->execute();
    $candidateResult = $candidateStmt->get_result();
    
    if ($candidateResult->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Candidate not found'
        ]);
        exit;
    }
    
    // Verify election exists
    $electionCheck = "SELECT election_id FROM election WHERE election_id = ?";
    $electionStmt = $conn->prepare($electionCheck);
    $electionStmt->bind_param('i', $election_id);
    $electionStmt->execute();
    $electionResult = $electionStmt->get_result();
    
    if ($electionResult->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid election ID provided'
        ]);
        exit;
    }
    
    // Check if another candidate with the same name already exists in this election (excluding current candidate)
    $duplicateCheck = "SELECT candidate_id FROM candidate WHERE candidate_name = ? AND election_id = ? AND candidate_id != ?";
    $duplicateStmt = $conn->prepare($duplicateCheck);
    $duplicateStmt->bind_param('sii', $candidate_name, $election_id, $candidate_id);
    $duplicateStmt->execute();
    $duplicateResult = $duplicateStmt->get_result();
    
    if ($duplicateResult->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'A candidate with this name already exists in the selected election'
        ]);
        exit;
    }
    
    // Update candidate
    $query = "UPDATE candidate SET 
                candidate_name = ?, 
                candidate_position = ?, 
                election_id = ?, 
                manifesto = ?, 
                symbol = ?, 
                updated_at = CURRENT_TIMESTAMP 
              WHERE candidate_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ssissi', $candidate_name, $candidate_position, $election_id, $manifesto, $symbol, $candidate_id);
    
    if ($stmt->execute()) {
        // Check if any rows were actually updated
        if ($stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Candidate updated successfully!',
                'candidate_id' => $candidate_id,
                'candidate_name' => $candidate_name
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'No changes were made to the candidate',
                'candidate_id' => $candidate_id,
                'candidate_name' => $candidate_name
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error updating candidate: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating candidate: ' . $e->getMessage()
    ]);
}

$conn->close();
?>