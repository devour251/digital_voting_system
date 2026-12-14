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
    error_log('Create election - Received input: ' . print_r($input, true));
    
    // Validate required fields (matching database schema)
    if (empty($input['title']) || empty($input['description']) || 
        empty($input['start_date']) || empty($input['end_date'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Missing required fields: title, description, start_date, end_date',
            'received_fields' => array_keys($input)
        ]);
        exit;
    }
    
    $election_name = trim($input['title']); // Frontend sends 'title', database expects 'election_name'
    $description = trim($input['description']);
    $start_date = $input['start_date'];
    $end_date = $input['end_date'];
    $status = isset($input['status']) ? $input['status'] : 'upcoming';
    
    // For now, use admin_id = 1 (default admin) - in production, get from session
    $created_by = 1;
    
    // Validate dates
    if (strtotime($start_date) >= strtotime($end_date)) {
        echo json_encode([
            'success' => false, 
            'message' => 'End date must be after start date'
        ]);
        exit;
    }
    
    // Check if election with same name exists (using correct table and column names)
    $checkQuery = "SELECT election_id FROM election WHERE election_name = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('s', $election_name);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Election with this name already exists'
        ]);
        exit;
    }
    
    // Insert new election (matching database schema)
    $insertQuery = "INSERT INTO election (election_name, description, start_date, end_date, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bind_param('sssssi', $election_name, $description, $start_date, $end_date, $status, $created_by);
    
    if ($insertStmt->execute()) {
        $electionId = $conn->insert_id;
        
        echo json_encode([
            'success' => true,
            'message' => 'Election created successfully',
            'election_id' => $electionId,
            'election' => [
                'id' => $electionId, // Frontend expects 'id'
                'election_id' => $electionId, // Database uses 'election_id'
                'title' => $election_name, // Frontend expects 'title'
                'election_name' => $election_name, // Database uses 'election_name'
                'description' => $description,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'status' => $status
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create election: ' . $conn->error
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error creating election: ' . $e->getMessage()
    ]);
}

$conn->close();
?>