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
    error_log('Add candidate - Received input: ' . print_r($input, true));
    
    // Validate required fields (updated schema without voter_id)
    if (empty($input['name']) || empty($input['election_id'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields: name, election_id',
            'received_fields' => array_keys($input)
        ]);
        exit;
    }
    
    $candidate_name = trim($input['name']);
    $candidate_position = isset($input['party']) ? trim($input['party']) : '';
    $election_id = (int)$input['election_id'];
    $manifesto = isset($input['manifesto']) ? trim($input['manifesto']) : '';
    $symbol = isset($input['symbol']) ? trim($input['symbol']) : '';
    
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
    
    // Check if candidate already exists in this election
    $duplicateCheck = "SELECT candidate_id FROM candidate WHERE candidate_name = ? AND election_id = ?";
    $duplicateStmt = $conn->prepare($duplicateCheck);
    $duplicateStmt->bind_param('si', $candidate_name, $election_id);
    $duplicateStmt->execute();
    $duplicateResult = $duplicateStmt->get_result();
    
    if ($duplicateResult->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'A candidate with this name already exists in the selected election'
        ]);
        exit;
    }
    
    // Insert candidate (without voter_id)
    $query = "INSERT INTO candidate (candidate_name, candidate_position, election_id, manifesto, symbol) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('ssiss', $candidate_name, $candidate_position, $election_id, $manifesto, $symbol);
    
    if ($stmt->execute()) {
        $candidate_id = $conn->insert_id;
        
        echo json_encode([
            'success' => true,
            'message' => 'Candidate added successfully!',
            'candidate_id' => $candidate_id,
            'candidate_name' => $candidate_name
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error adding candidate: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error adding candidate: ' . $e->getMessage()
    ]);
}

$conn->close();
?>